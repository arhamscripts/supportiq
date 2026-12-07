<?php

use App\Enums\AiSuggestionType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\ActivityLog;
use App\Models\AiSuggestion;
use App\Models\AiUsageLog;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\KbArticle;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Database\QueryException;

test('tickets get a readable reference and enum defaults (FR-12)', function () {
    $ticket = Ticket::factory()->create(['priority' => TicketPriority::High])->fresh();

    expect($ticket->reference)->toBe(Ticket::formatReference($ticket->id))
        ->and($ticket->reference)->toMatch('/^SIQ-\d{6}$/')
        ->and($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->priority)->toBe(TicketPriority::High);
});

test('ticket scopes filter by state, assignee, customer and search term', function () {
    $agent = User::factory()->agent()->create();
    $customer = User::factory()->customer()->create();

    $mine = Ticket::factory()->assignedTo($agent)->create([
        'customer_id' => $customer->id,
        'subject' => 'Invoice shows the wrong VAT amount',
        'description' => 'Billed twice this month.',
    ]);
    $resolved = Ticket::factory()->status(TicketStatus::Resolved)->create([
        'subject' => 'Password reset email missing',
        'description' => 'Nothing arrived.',
    ]);
    $unassigned = Ticket::factory()->create([
        'subject' => 'Cannot upload avatar',
        'description' => 'Upload spinner never stops.',
    ]);

    expect(Ticket::open()->pluck('id')->all())->toEqualCanonicalizing([$mine->id, $unassigned->id])
        ->and(Ticket::assignedTo($agent)->pluck('id')->all())->toBe([$mine->id])
        ->and(Ticket::assignedTo(null)->pluck('id')->all())->toEqualCanonicalizing([$resolved->id, $unassigned->id])
        ->and(Ticket::forCustomer($customer)->pluck('id')->all())->toBe([$mine->id])
        ->and(Ticket::search('INVOICE')->pluck('id')->all())->toBe([$mine->id])
        ->and(Ticket::search($mine->fresh()->reference)->pluck('id')->all())->toBe([$mine->id])
        ->and(Ticket::search('  ')->count())->toBe(3);
});

test('public comments exclude internal notes (FR-23)', function () {
    $ticket = Ticket::factory()->create();
    TicketComment::factory()->create(['ticket_id' => $ticket->id]);
    TicketComment::factory()->internal()->create(['ticket_id' => $ticket->id]);

    expect($ticket->comments)->toHaveCount(2)
        ->and($ticket->publicComments)->toHaveCount(1)
        ->and($ticket->publicComments->first()->is_internal)->toBeFalse();
});

test('latestTriage returns the newest triage suggestion, ignoring reply drafts', function () {
    $ticket = Ticket::factory()->create();
    AiSuggestion::factory()->create(['ticket_id' => $ticket->id]);
    $newest = AiSuggestion::factory()->create(['ticket_id' => $ticket->id]);
    AiSuggestion::factory()->reply()->create(['ticket_id' => $ticket->id]);

    $loaded = Ticket::with('latestTriage')->find($ticket->id);

    expect($loaded->latestTriage->id)->toBe($newest->id)
        ->and($loaded->latestTriage->type)->toBe(AiSuggestionType::Triage);
});

test('relationships resolve across the schema', function () {
    $agent = User::factory()->agent()->create();
    $category = Category::factory()->create();
    $ticket = Ticket::factory()->assignedTo($agent)->create(['category_id' => $category->id]);
    $comment = TicketComment::factory()->create(['ticket_id' => $ticket->id, 'user_id' => $agent->id]);
    $attachment = Attachment::factory()->create(['ticket_id' => $ticket->id, 'comment_id' => $comment->id]);
    $article = KbArticle::factory()->published()->create(['author_id' => $agent->id, 'category_id' => $category->id]);
    $draft = AiSuggestion::factory()->reply()->create(['ticket_id' => $ticket->id]);
    $draft->sources()->attach($article);
    $log = AiUsageLog::factory()->create(['ai_suggestion_id' => $draft->id, 'ticket_id' => $ticket->id]);
    ActivityLog::factory()->create(['ticket_id' => $ticket->id, 'user_id' => $agent->id]);

    expect($ticket->assignee->is($agent))->toBeTrue()
        ->and($ticket->category->is($category))->toBeTrue()
        ->and($agent->assignedTickets)->toHaveCount(1)
        ->and($agent->comments)->toHaveCount(1)
        ->and($agent->articles)->toHaveCount(1)
        ->and($comment->author->is($agent))->toBeTrue()
        ->and($comment->attachments->first()->is($attachment))->toBeTrue()
        ->and($attachment->toArray())->not->toHaveKey('path')
        ->and($category->tickets)->toHaveCount(1)
        ->and($category->articles)->toHaveCount(1)
        ->and($draft->sources->first()->is($article))->toBeTrue()
        ->and($article->suggestions->first()->is($draft))->toBeTrue()
        ->and($draft->usageLogs->first()->is($log))->toBeTrue()
        ->and($ticket->activities)->toHaveCount(2) // "created" (TicketObserver) + the one above
        ->and($ticket->aiSuggestions)->toHaveCount(1);
});

test('deleting a ticket cascades to its conversation and AI data', function () {
    $ticket = Ticket::factory()->create();
    TicketComment::factory()->create(['ticket_id' => $ticket->id]);
    AiSuggestion::factory()->create(['ticket_id' => $ticket->id]);
    ActivityLog::factory()->create(['ticket_id' => $ticket->id]);

    $ticket->forceDelete();

    expect(TicketComment::count())->toBe(0)
        ->and(AiSuggestion::count())->toBe(0)
        ->and(ActivityLog::count())->toBe(0);
});

test('soft-deleted tickets are hidden but restorable', function () {
    $ticket = Ticket::factory()->create();

    $ticket->delete();

    expect(Ticket::count())->toBe(0)
        ->and(Ticket::withTrashed()->count())->toBe(1);
});

test('deleting an agent account keeps their comments on other tickets', function () {
    $agent = User::factory()->agent()->create();
    $comment = TicketComment::factory()->create(['user_id' => $agent->id]);

    $agent->delete();

    expect($comment->fresh())->not->toBeNull()
        ->and($comment->fresh()->user_id)->toBeNull();
});

test('a category used by KB articles cannot be deleted', function () {
    $article = KbArticle::factory()->create();

    expect(fn () => $article->category->delete())->toThrow(QueryException::class);
});

test('AI usage logs are append-only (FR-45)', function () {
    $log = AiUsageLog::factory()->create();

    expect(fn () => $log->update(['total_tokens' => 1]))->toThrow(LogicException::class);
});

test('category slugs are generated from the name', function () {
    expect(Category::create(['name' => 'Feature Request'])->slug)->toBe('feature-request');
});
