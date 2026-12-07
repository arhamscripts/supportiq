<?php

use App\Enums\AiSuggestionStatus;
use App\Enums\TicketStatus;
use App\Models\AiSuggestion;
use App\Models\Category;
use App\Models\KbArticle;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/*
| PRD §11 roles and permissions matrix, one test per row group.
*/

beforeEach(function () {
    $this->customer = User::factory()->customer()->create();
    $this->otherCustomer = User::factory()->customer()->create();
    $this->agent = User::factory()->agent()->create();
    $this->admin = User::factory()->admin()->create();

    $this->ticket = Ticket::factory()->create(['customer_id' => $this->customer->id]);
});

test('tickets: customers see and act on their own tickets only (T-01)', function () {
    foreach (['view', 'close'] as $ability) {
        expect($this->customer->can($ability, $this->ticket))->toBeTrue()
            ->and($this->otherCustomer->can($ability, $this->ticket))->toBeFalse()
            ->and($this->agent->can($ability, $this->ticket))->toBeTrue()
            ->and($this->admin->can($ability, $this->ticket))->toBeTrue();
    }

    foreach ([$this->customer, $this->agent, $this->admin] as $user) {
        expect($user->can('create', Ticket::class))->toBeTrue();
    }
});

test('tickets: only staff assign, change status/priority, see notes and activity', function () {
    foreach (['update', 'assign', 'viewInternalNotes', 'viewActivity'] as $ability) {
        expect($this->customer->can($ability, $this->ticket))->toBeFalse()
            ->and($this->agent->can($ability, $this->ticket))->toBeTrue()
            ->and($this->admin->can($ability, $this->ticket))->toBeTrue();
    }
});

test('tickets: only admins soft delete', function () {
    expect($this->customer->can('delete', $this->ticket))->toBeFalse()
        ->and($this->agent->can('delete', $this->ticket))->toBeFalse()
        ->and($this->admin->can('delete', $this->ticket))->toBeTrue()
        ->and($this->admin->can('forceDelete', $this->ticket))->toBeFalse();
});

test('tickets: close and reopen depend on the current status', function () {
    $closed = Ticket::factory()->status(TicketStatus::Closed)->create(['customer_id' => $this->customer->id]);

    expect($this->customer->can('close', $closed))->toBeFalse()
        ->and($this->customer->can('reopen', $closed))->toBeTrue()
        ->and($this->customer->can('reopen', $this->ticket))->toBeFalse()
        ->and($this->otherCustomer->can('reopen', $closed))->toBeFalse();
});

test('comments: public replies for owner and staff, internal notes for staff only', function () {
    $ask = fn (User $user, bool $internal) => Gate::forUser($user)
        ->allows('create', [TicketComment::class, $this->ticket, $internal]);

    expect($ask($this->customer, false))->toBeTrue()
        ->and($ask($this->otherCustomer, false))->toBeFalse()
        ->and($ask($this->customer, true))->toBeFalse()
        ->and($ask($this->agent, true))->toBeTrue()
        ->and($ask($this->admin, true))->toBeTrue();

    $note = TicketComment::factory()->internal()->create(['ticket_id' => $this->ticket->id]);
    $reply = TicketComment::factory()->create(['ticket_id' => $this->ticket->id]);

    expect($this->customer->can('view', $note))->toBeFalse()
        ->and($this->customer->can('view', $reply))->toBeTrue()
        ->and($this->otherCustomer->can('view', $reply))->toBeFalse()
        ->and($this->agent->can('view', $note))->toBeTrue();
});

test('AI suggestions: staff only, and only pending ones can be reviewed', function () {
    $pending = AiSuggestion::factory()->create(['ticket_id' => $this->ticket->id]);
    $accepted = AiSuggestion::factory()->status(AiSuggestionStatus::Accepted)->create(['ticket_id' => $this->ticket->id]);

    expect($this->customer->can('view', $pending))->toBeFalse()
        ->and($this->agent->can('view', $pending))->toBeTrue()
        ->and(Gate::forUser($this->customer)->allows('create', [AiSuggestion::class, $this->ticket]))->toBeFalse()
        ->and(Gate::forUser($this->agent)->allows('create', [AiSuggestion::class, $this->ticket]))->toBeTrue()
        ->and($this->agent->can('review', $pending))->toBeTrue()
        ->and($this->admin->can('review', $pending))->toBeTrue()
        ->and($this->agent->can('review', $accepted))->toBeFalse()
        ->and($this->customer->can('review', $pending))->toBeFalse();
});

test('knowledge base: everyone reads published, staff write, admins publish', function () {
    $published = KbArticle::factory()->published()->create();
    $draft = KbArticle::factory()->create();

    expect(Gate::forUser(null)->allows('view', $published))->toBeTrue()
        ->and(Gate::forUser(null)->allows('view', $draft))->toBeFalse()
        ->and($this->customer->can('view', $draft))->toBeFalse()
        ->and($this->agent->can('view', $draft))->toBeTrue();

    expect($this->customer->can('create', KbArticle::class))->toBeFalse()
        ->and($this->agent->can('create', KbArticle::class))->toBeTrue()
        ->and($this->agent->can('update', $draft))->toBeTrue();

    foreach (['publish', 'archive', 'delete'] as $ability) {
        expect($this->agent->can($ability, $draft))->toBeFalse()
            ->and($this->admin->can($ability, $draft))->toBeTrue();
    }
});

test('categories and users: admin only, and admins cannot demote or deactivate themselves', function () {
    $category = Category::factory()->create();

    expect($this->agent->can('create', Category::class))->toBeFalse()
        ->and($this->admin->can('delete', $category))->toBeTrue()
        ->and($this->agent->can('viewAny', User::class))->toBeFalse()
        ->and($this->admin->can('viewAny', User::class))->toBeTrue()
        ->and($this->admin->can('changeRole', $this->agent))->toBeTrue()
        ->and($this->admin->can('changeRole', $this->admin))->toBeFalse()
        ->and($this->admin->can('deactivate', $this->admin))->toBeFalse()
        ->and($this->admin->can('deactivate', $this->agent))->toBeTrue()
        ->and($this->admin->can('activate', $this->agent))->toBeFalse();
});

test('analytics, AI logs and the global activity log are admin only (T-16)', function () {
    foreach (['viewAnalytics', 'viewAiUsageLogs', 'viewActivityLog'] as $gate) {
        expect(Gate::forUser($this->customer)->allows($gate))->toBeFalse()
            ->and(Gate::forUser($this->agent)->allows($gate))->toBeFalse()
            ->and(Gate::forUser($this->admin)->allows($gate))->toBeTrue();
    }
});
