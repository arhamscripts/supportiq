<?php

use App\Enums\AiUsageStatus;
use App\Jobs\EmbedKbArticleJob;
use App\Models\AiUsageLog;
use App\Models\Category;
use App\Models\KbArticle;
use App\Models\User;
use App\Repositories\Contracts\KnowledgeBaseRepositoryInterface;
use App\Services\Ai\AiCallContext;
use App\Services\Ai\EmbeddingService;
use App\Services\Ai\KnowledgeBaseSearch;
use App\Services\Ai\LlmException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;

/**
 * Phase 6: embeddings and hybrid KB search (FR-52, FR-53, T-17–T-19). The
 * provider is always faked; the search runs on the real PostgreSQL +
 * pgvector test database.
 */
beforeEach(function () {
    Sleep::fake();

    $this->admin = User::factory()->admin()->create();
    $this->billing = Category::factory()->create(['name' => 'Billing']);
});

/** A published article with a stored vector along the given axis. */
function embeddedArticle(string $title, string $body, ?int $axis, array $state = []): KbArticle
{
    $article = KbArticle::factory()->published()->create(['title' => $title, 'body' => $body, ...$state]);

    if ($axis !== null) {
        app(KnowledgeBaseRepositoryInterface::class)->storeEmbedding($article, fakeVector($axis));
    }

    return $article;
}

function searchKb(string $query): array
{
    return app(KnowledgeBaseSearch::class)
        ->search($query, new AiCallContext('kb_search'))
        ->pluck('title')
        ->all();
}

test('T-17: a semantically related article ranks first even with no shared keywords', function () {
    enableAi();
    // "money back" shares no word with the refund article, but means the same.
    embeddedArticle('Getting a refund for a double charge', 'If you were charged twice, we return the duplicate payment to your card.', 0);
    // Shares both words, but is about something else.
    embeddedArticle('Backing up your account data', 'Back up your files every week. Backups cost no extra money.', 9);
    embeddedArticle('Resetting your password', 'Use the "Forgot password" link on the sign-in page.', 5);
    Http::fake(['*/embeddings' => Http::response(embeddingReply(fakeVector(0, 1)))]);

    expect(searchKb('money back'))->toBe([
        'Getting a refund for a double charge',
        'Backing up your account data',
    ]);

    // The query was embedded with Qwen3's query instruction.
    Http::assertSent(fn (Request $request) => $request['model'] === 'Qwen/Qwen3-Embedding-0.6B'
        && str_ends_with($request['input'][0], 'Query: money back'));
    expect(AiUsageLog::sole())
        ->operation->toBe('kb_search')
        ->model->toBe('Qwen/Qwen3-Embedding-0.6B')
        ->response->toBe('1 vector of 1024 dimensions');
});

test('T-18: search falls back to keyword results when embeddings fail', function () {
    enableAi();
    embeddedArticle('Getting a refund for a double charge', 'We return the duplicate payment.', 0);
    embeddedArticle('Backing up your account data', 'Back up your files. Backups cost no extra money.', 9);
    Http::fake(['*/embeddings' => Http::response(['error' => ['message' => 'Model is loading']], 503)]);

    expect(searchKb('money back'))->toBe(['Backing up your account data']);
    expect(AiUsageLog::sole())
        ->status->toBe(AiUsageStatus::Error)
        ->error_message->toBe('The AI provider returned HTTP 503. Model is loading');
});

test('with AI off, search is keyword-only and calls nobody', function () {
    Http::fake();
    embeddedArticle('Getting a refund for a double charge', 'We return the duplicate payment.', 0);

    expect(searchKb('refund'))->toBe(['Getting a refund for a double charge']);
    Http::assertNothingSent();
});

test('search returns only published articles, at most five', function () {
    enableAi();
    Http::fake(['*/embeddings' => Http::response(embeddingReply(fakeVector(0)))]);
    embeddedArticle('Refund rules (draft)', 'Refund draft.', 0, ['status' => 'draft', 'published_at' => null]);
    embeddedArticle('Old refund rules', 'Refund archived.', 0, ['status' => 'archived']);
    foreach (range(1, 7) as $i) {
        embeddedArticle("Refund question {$i}", 'How refunds work.', null);
    }

    $titles = searchKb('refund');

    expect($titles)->toHaveCount(5)
        ->each->toStartWith('Refund question');
});

test('a vector with the wrong number of dimensions is refused', function () {
    enableAi();
    $article = KbArticle::factory()->published()->create();
    Http::fake(['*/embeddings' => Http::response(embeddingReply([0.1, 0.2, 0.3]))]);

    expect(fn () => (new EmbedKbArticleJob($article))->handle(app(EmbeddingService::class)))
        ->toThrow(LlmException::class, 'The embedding has 3 dimensions; 1024 were expected.');
    expect($article->fresh()->embedded_at)->toBeNull();
});

test('T-19: publishing an article queues EmbedKbArticleJob, and the job stores a vector', function () {
    enableAi();
    Queue::fake();

    $this->actingAs($this->admin)->post(route('kb.store'), [
        'title' => 'Getting a refund',
        'category_id' => $this->billing->id,
        'body' => 'We return duplicate payments within 5 to 7 working days.',
        'publish' => true,
    ])->assertSessionHasNoErrors();

    $article = KbArticle::sole();
    Queue::assertPushedOn('ai', EmbedKbArticleJob::class, fn (EmbedKbArticleJob $job) => $job->article->is($article));

    // Run the job against the faked provider.
    Http::fake(['*/embeddings' => Http::response(embeddingReply(fakeVector(3)))]);
    $updatedAt = $article->updated_at;
    $this->travel(5)->minutes();
    app()->call([new EmbedKbArticleJob($article), 'handle']);

    $article->refresh();
    expect($article->embedded_at)->not->toBeNull()
        // Embedding is not an edit: "last updated" stays the same.
        ->and($article->updated_at->equalTo($updatedAt))->toBeTrue()
        ->and(DB::table('kb_articles')->where('id', $article->id)->value('embedding'))->toStartWith('[0,0,0,1');
    Http::assertSent(fn (Request $request) => $request['input'] === ["Getting a refund\n\nWe return duplicate payments within 5 to 7 working days."]);
    expect(AiUsageLog::sole()->operation)->toBe('embedding');
});

test('drafts and unchanged articles are not embedded; edits replace the old vector', function () {
    enableAi();
    Queue::fake();

    // A draft: nothing to embed yet.
    $this->actingAs($this->admin)->post(route('kb.store'), [
        'title' => 'Draft article',
        'category_id' => $this->billing->id,
        'body' => 'Not ready to publish yet, still writing.',
    ])->assertSessionHasNoErrors();
    Queue::assertNothingPushed();

    $article = embeddedArticle('Getting a refund', 'Old text about getting a refund.', 2, ['category_id' => $this->billing->id]);

    // Only the tags change: the vector still fits.
    $this->actingAs($this->admin)->patch(route('kb.update', $article), [
        'title' => 'Getting a refund',
        'category_id' => $this->billing->id,
        'body' => 'Old text about getting a refund.',
        'tags' => ['refunds'],
    ])->assertSessionHasNoErrors();
    Queue::assertNothingPushed();
    expect($article->fresh()->embedded_at)->not->toBeNull();

    // The body changes: the old vector is dropped and a new one queued.
    $this->actingAs($this->admin)->patch(route('kb.update', $article), [
        'title' => 'Getting a refund',
        'category_id' => $this->billing->id,
        'body' => 'New text about refunds and how long they take.',
    ])->assertSessionHasNoErrors();
    Queue::assertPushedOn('ai', EmbedKbArticleJob::class);
    expect($article->fresh()->embedded_at)->toBeNull()
        ->and(DB::table('kb_articles')->where('id', $article->id)->value('embedding'))->toBeNull();
});

test('nothing is embedded while AI is off', function () {
    Queue::fake();

    $this->actingAs($this->admin)->post(route('kb.store'), [
        'title' => 'Getting a refund',
        'category_id' => $this->billing->id,
        'body' => 'How refunds work, step by step.',
        'publish' => true,
    ])->assertSessionHasNoErrors();

    Queue::assertNothingPushed();
});

test('the job skips articles that were unpublished before it ran', function () {
    enableAi();
    Http::fake();
    $article = KbArticle::factory()->archived()->create();

    app()->call([new EmbedKbArticleJob($article), 'handle']);

    Http::assertNothingSent();
});

test('kb:embed queues published articles without a vector, or all with --fresh', function () {
    $this->artisan('kb:embed')->expectsOutputToContain('AI is off')->assertFailed();

    enableAi();
    Queue::fake();
    embeddedArticle('Has a vector', 'Text.', 1);
    KbArticle::factory()->published()->create();
    KbArticle::factory()->create();

    $this->artisan('kb:embed')->expectsOutputToContain('Queued 1 article')->assertSuccessful();
    Queue::assertPushed(EmbedKbArticleJob::class, 1);

    $this->artisan('kb:embed --fresh')->expectsOutputToContain('Queued 2 articles')->assertSuccessful();
});

test('an article waiting to be embedded is queued only once', function () {
    enableAi();
    Queue::fake();
    KbArticle::factory()->published()->create();

    $this->artisan('kb:embed')->assertSuccessful();
    $this->artisan('kb:embed')->assertSuccessful();

    Queue::assertPushed(EmbedKbArticleJob::class, 1);
});
