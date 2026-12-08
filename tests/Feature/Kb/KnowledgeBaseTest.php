<?php

use App\Enums\KbArticleStatus;
use App\Models\AiSuggestion;
use App\Models\Category;
use App\Models\KbArticle;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Phase 4: KB list and editor (FR-50, PRD §10 pages 11–12). Agents write;
 * only admins publish, archive and delete (§11). Runs on PostgreSQL.
 */
beforeEach(function () {
    $this->agent = User::factory()->agent()->create();
    $this->admin = User::factory()->admin()->create();
    $this->customer = User::factory()->customer()->create();
    $this->category = Category::factory()->create(['name' => 'Billing']);
});

function articleInput(array $overrides = []): array
{
    return [
        'title' => 'How refunds work',
        'category_id' => test()->category->id,
        'body' => "## Refunds\n\nWe refund within **14 days** of purchase.",
        'tags' => ['refund'],
        ...$overrides,
    ];
}

test('the schema has the pgvector embedding column and both search indexes (NFR-07)', function () {
    $indexes = collect(DB::select("select indexdef from pg_indexes where tablename = 'kb_articles'"))->pluck('indexdef');

    expect(Schema::getColumnType('kb_articles', 'embedding'))->toBe('vector')
        ->and($indexes->contains(fn ($def) => str_contains($def, 'USING hnsw (embedding vector_cosine_ops)')))->toBeTrue()
        ->and($indexes->contains(fn ($def) => str_contains($def, 'USING gin') && str_contains($def, 'to_tsvector')))->toBeTrue();

    // The vector is never serialised.
    expect(KbArticle::factory()->create()->toArray())->not->toHaveKey('embedding');
});

test('staff see the list with status counts; customers and guests do not', function () {
    KbArticle::factory()->published()->count(2)->create();
    KbArticle::factory()->create();
    KbArticle::factory()->archived()->create();

    foreach ([$this->agent, $this->admin] as $user) {
        $this->actingAs($user)->get(route('kb.index'))
            ->assertInertia(fn (Assert $page) => $page->component('Kb/Index')
                ->where('articles.meta.total', 4)
                ->where('counts', ['draft' => 1, 'published' => 2, 'archived' => 1])
                ->where('filters', ['q' => '', 'status' => 'all', 'category' => ''])
                ->missing('articles.data.0.body'));
    }

    $this->actingAs($this->customer)->get(route('kb.index'))->assertForbidden();
    auth()->logout();
    $this->get(route('kb.index'))->assertRedirect(route('login'));
});

test('the list filters by status and category and searches by relevance', function () {
    $other = Category::factory()->create();
    $titleMatch = KbArticle::factory()->published()->create(['title' => 'Resetting your password', 'body' => 'Use the forgot link.', 'category_id' => $this->category->id]);
    $bodyMatch = KbArticle::factory()->create(['title' => 'Signing in', 'body' => 'If you forget it, reset the password from the login page.', 'category_id' => $other->id]);
    KbArticle::factory()->create(['title' => 'Invoices', 'body' => 'Download them as PDF.']);

    // Stemming: "reset passwords" finds "Resetting your password"; the title match ranks first.
    $this->actingAs($this->agent)->get(route('kb.index', ['q' => 'reset passwords']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('articles.meta.total', 2)
            ->where('articles.data.0.id', $titleMatch->id)
            ->where('articles.data.1.id', $bodyMatch->id));

    // A partial word still matches titles while typing.
    $this->actingAs($this->agent)->get(route('kb.index', ['q' => 'invo']))
        ->assertInertia(fn (Assert $page) => $page->where('articles.meta.total', 1));

    $this->actingAs($this->agent)->get(route('kb.index', ['status' => 'draft', 'category' => (string) $other->id]))
        ->assertInertia(fn (Assert $page) => $page->where('articles.meta.total', 1)->where('articles.data.0.id', $bodyMatch->id));

    // Unknown values fall back to the defaults.
    $this->actingAs($this->agent)->get(route('kb.index', ['status' => 'bogus', 'category' => 'x']))
        ->assertInertia(fn (Assert $page) => $page->where('articles.meta.total', 3)->where('filters.status', 'all'));
});

test('agents create drafts with a unique slug and normalised tags', function () {
    KbArticle::factory()->create(['slug' => 'how-refunds-work']);

    $this->actingAs($this->agent)
        ->post(route('kb.store'), articleInput(['tags' => ['Refund', ' refund ', 'Billing', '']]))
        ->assertRedirect()
        ->assertSessionHas('success', 'Draft saved.');

    $article = KbArticle::latest('id')->first();

    expect($article->slug)->toBe('how-refunds-work-2')
        ->and($article->status)->toBe(KbArticleStatus::Draft)
        ->and($article->published_at)->toBeNull()
        ->and($article->author_id)->toBe($this->agent->id)
        ->and($article->tags)->toBe(['refund', 'billing']);

    $this->actingAs($this->agent)->get(route('kb.edit', $article))
        ->assertInertia(fn (Assert $page) => $page->component('Kb/Form')
            ->where('article.body', $article->body)
            ->where('can', ['publish' => false, 'archive' => false, 'delete' => false]));
});

test('only admins can publish, so agents cannot save and publish', function () {
    $this->actingAs($this->agent)->post(route('kb.store'), articleInput(['publish' => true]))->assertForbidden();
    expect(KbArticle::count())->toBe(0);

    $draft = KbArticle::factory()->create();
    $this->actingAs($this->agent)->patch(route('kb.update', $draft), articleInput(['publish' => true]))->assertForbidden();
    expect($draft->fresh()->status)->toBe(KbArticleStatus::Draft);

    Carbon::setTestNow('2026-12-09 10:00:00');
    $this->actingAs($this->admin)->post(route('kb.store'), articleInput(['publish' => true]))
        ->assertSessionHas('success', 'Article published.');

    $article = KbArticle::where('author_id', $this->admin->id)->first();
    expect($article->status)->toBe(KbArticleStatus::Published)
        ->and($article->published_at->toDateTimeString())->toBe('2026-12-09 10:00:00');

    $this->actingAs($this->admin)->get(route('kb.create'))
        ->assertInertia(fn (Assert $page) => $page->where('article', null)->where('can.publish', true));
});

test('the slug follows the title until the article is first published', function () {
    $draft = KbArticle::factory()->create(['title' => 'Old title', 'slug' => 'old-title', 'category_id' => $this->category->id]);

    $this->actingAs($this->agent)->patch(route('kb.update', $draft), articleInput(['title' => 'Better title']))
        ->assertSessionHas('success', 'Article saved.');
    expect($draft->fresh()->slug)->toBe('better-title');

    // Agents may edit a published article (§11); its URL stays the same.
    $published = KbArticle::factory()->published()->create(['title' => 'Live', 'slug' => 'live']);
    $this->actingAs($this->agent)->patch(route('kb.update', $published), articleInput(['title' => 'Live, renamed']));

    expect($published->fresh())
        ->title->toBe('Live, renamed')
        ->slug->toBe('live')
        ->status->toBe(KbArticleStatus::Published);
});

test('the editor validates the article', function (array $input, string $field) {
    $this->actingAs($this->agent)
        ->post(route('kb.store'), articleInput($input))
        ->assertSessionHasErrors($field);

    expect(KbArticle::count())->toBe(0);
})->with([
    'missing title' => [['title' => '  '], 'title'],
    'short title' => [['title' => 'Hi'], 'title'],
    'unknown category' => [['category_id' => 999999], 'category_id'],
    'short body' => [['body' => 'Too short'], 'body'],
    'too many tags' => [['tags' => array_map(fn ($i) => "tag{$i}", range(1, 11))], 'tags'],
    'long tag' => [['tags' => [str_repeat('a', 31)]], 'tags.0'],
]);

test('admins archive, republish and delete; agents cannot', function () {
    $article = KbArticle::factory()->published()->create(['published_at' => '2026-11-01 09:00:00', 'category_id' => $this->category->id]);

    $this->actingAs($this->agent)->post(route('kb.archive', $article))->assertForbidden();
    $this->actingAs($this->agent)->delete(route('kb.destroy', $article))->assertForbidden();

    $this->actingAs($this->admin)->post(route('kb.archive', $article))->assertSessionHas('success');
    expect($article->fresh()->status)->toBe(KbArticleStatus::Archived);
    $this->get(route('help.show', $article->slug))->assertNotFound();

    // Publishing again keeps the first publication date.
    $this->actingAs($this->admin)->patch(route('kb.update', $article), articleInput(['publish' => true]));
    expect($article->fresh())
        ->status->toBe(KbArticleStatus::Published)
        ->published_at->toDateTimeString()->toBe('2026-11-01 09:00:00');

    // Deleting also removes it from the AI drafts that cited it.
    $suggestion = AiSuggestion::factory()->create();
    $suggestion->sources()->attach($article);

    $this->actingAs($this->admin)->delete(route('kb.destroy', $article))
        ->assertRedirect(route('kb.index'));
    expect(KbArticle::find($article->id))->toBeNull()
        ->and($suggestion->sources()->count())->toBe(0);
});

test('the preview renders Markdown and strips scripts and unsafe links', function () {
    $body = "# Title\n\n| a | b |\n| - | - |\n| 1 | 2 |\n\n<script>alert(1)</script>\n\n[bad](javascript:alert(1)) [good](https://example.com)";

    $html = $this->actingAs($this->agent)
        ->postJson(route('kb.preview'), ['body' => $body])
        ->assertOk()
        ->json('html');

    expect($html)->toContain('<h1>Title</h1>')
        ->toContain('<table>')
        ->toContain('href="https://example.com"')
        ->not->toContain('<script')
        ->not->toContain('javascript:');

    $this->actingAs($this->customer)->postJson(route('kb.preview'), ['body' => 'x'])->assertForbidden();
});

test('a category with KB articles cannot be deleted', function () {
    KbArticle::factory()->create(['category_id' => $this->category->id]);

    $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $this->category));

    expect(Category::find($this->category->id))->not->toBeNull();
});
