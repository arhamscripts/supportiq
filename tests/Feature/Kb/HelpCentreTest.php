<?php

use App\Models\Category;
use App\Models\KbArticle;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Phase 4: the public help centre (FR-51, PRD §10 page 7).
 */
beforeEach(function () {
    $this->billing = Category::factory()->create(['name' => 'Billing', 'slug' => 'billing']);
    $this->account = Category::factory()->create(['name' => 'Account', 'slug' => 'account']);
});

test('guests browse published articles only, without staff fields', function () {
    $published = KbArticle::factory()->published()->create([
        'category_id' => $this->billing->id,
        'body' => "Refunds take **5–10 days** & reach your card.\n\n- One\n- Two",
    ]);
    KbArticle::factory()->create(['category_id' => $this->billing->id]);
    KbArticle::factory()->archived()->create(['category_id' => $this->account->id]);

    $this->get(route('help.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Help/Index')
            ->where('articles.meta.total', 1)
            ->where('articles.data.0.id', $published->id)
            ->where('articles.data.0.excerpt', 'Refunds take 5–10 days & reach your card. One Two')
            ->missing('articles.data.0.body')
            ->missing('articles.data.0.status')
            ->missing('articles.data.0.author')
            // Only categories with published articles, with their counts.
            ->where('categories', [['name' => 'Billing', 'slug' => 'billing', 'count' => 1]]));
});

test('search ranks the best match first and categories filter by slug', function () {
    $refund = KbArticle::factory()->published()->create(['title' => 'Requesting a refund', 'body' => 'Open a billing ticket.', 'category_id' => $this->billing->id]);
    $mention = KbArticle::factory()->published()->create(['title' => 'Cancelling your plan', 'body' => 'Cancelled plans are not refunded.', 'category_id' => $this->account->id]);
    KbArticle::factory()->published()->create(['title' => 'Two-factor authentication', 'body' => 'Use an app.', 'category_id' => $this->account->id]);

    $this->get(route('help.index', ['q' => 'refunds']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('articles.meta.total', 2)
            ->where('articles.data.0.id', $refund->id)
            ->where('articles.data.1.id', $mention->id)
            ->where('filters', ['q' => 'refunds', 'category' => '']));

    $this->get(route('help.index', ['q' => 'refunds', 'category' => 'account']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('articles.meta.total', 1)
            ->where('articles.data.0.id', $mention->id)
            ->where('filters.category', 'account'));

    // An unknown category shows everything.
    $this->get(route('help.index', ['category' => 'nope']))
        ->assertInertia(fn (Assert $page) => $page->where('articles.meta.total', 3)->where('filters.category', ''));
});

test('an article page shows sanitised HTML and related articles from its category', function () {
    $article = KbArticle::factory()->published()->create([
        'category_id' => $this->billing->id,
        'body' => "## Steps\n\n<script>alert('x')</script>\n\n1. Open **Billing**",
    ]);
    $related = KbArticle::factory()->published()->create(['category_id' => $this->billing->id]);
    KbArticle::factory()->create(['category_id' => $this->billing->id]);
    KbArticle::factory()->published()->create(['category_id' => $this->account->id]);

    $this->get(route('help.show', $article->slug))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Help/Show')
            ->where('article.id', $article->id)
            ->where('article.category', ['name' => 'Billing', 'slug' => 'billing'])
            ->where('html', fn (string $html) => str_contains($html, '<h2>Steps</h2>')
                && str_contains($html, '<strong>Billing</strong>')
                && ! str_contains($html, '<script'))
            ->has('related', 1)
            ->where('related.0.id', $related->id));
});

test('drafts, archived articles and unknown slugs are a 404 for everyone', function () {
    $draft = KbArticle::factory()->create();
    $archived = KbArticle::factory()->archived()->create();
    $admin = User::factory()->admin()->create();

    foreach ([$draft->slug, $archived->slug, 'does-not-exist'] as $slug) {
        $this->get(route('help.show', $slug))->assertNotFound();
        $this->actingAs($admin)->get(route('help.show', $slug))->assertNotFound();
        auth()->logout();
    }
});

test('signed-in customers use the help centre too, in a bounded number of queries', function () {
    KbArticle::factory()->published()->count(15)->create(['category_id' => $this->billing->id]);
    $customer = User::factory()->customer()->create();

    DB::enableQueryLog();
    $this->actingAs($customer)->get(route('help.index'))
        ->assertInertia(fn (Assert $page) => $page->has('articles.data', 12)->where('articles.meta.total', 15));

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(8);
});
