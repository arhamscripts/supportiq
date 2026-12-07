<?php

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\AiSuggestion;
use App\Models\AiUsageLog;
use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;

test('role helpers reflect the user role', function () {
    $customer = User::factory()->customer()->make();
    $agent = User::factory()->agent()->make();
    $admin = User::factory()->admin()->make();

    expect($customer->isCustomer())->toBeTrue()
        ->and($customer->isStaff())->toBeFalse()
        ->and($agent->isAgent())->toBeTrue()
        ->and($agent->isAdmin())->toBeFalse()
        ->and($admin->isAdmin())->toBeTrue()
        ->and($admin->hasRole(Role::Agent, Role::Admin))->toBeTrue()
        ->and($customer->hasRole(Role::Agent, Role::Admin))->toBeFalse()
        ->and(User::factory()->make()->profile_photo_url)->toBe('');
});

test('a customer has many tickets', function () {
    $customer = User::factory()->create();
    Ticket::factory()->count(2)->create(['customer_id' => $customer->id]);

    expect($customer->tickets)->toHaveCount(2)
        ->and($customer->tickets->first()->customer->is($customer))->toBeTrue();
});

test('child records resolve back to their ticket and people', function () {
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->create();

    $comment = TicketComment::factory()->create(['ticket_id' => $ticket->id, 'user_id' => $agent->id]);
    $attachment = Attachment::factory()->create([
        'ticket_id' => $ticket->id,
        'comment_id' => $comment->id,
        'uploaded_by' => $agent->id,
    ]);
    $draft = AiSuggestion::factory()->reply()->create([
        'ticket_id' => $ticket->id,
        'requested_by' => $agent->id,
        'reviewed_by' => $agent->id,
    ]);
    $log = AiUsageLog::factory()->create([
        'user_id' => $agent->id,
        'ticket_id' => $ticket->id,
        'ai_suggestion_id' => $draft->id,
    ]);
    $activity = ActivityLog::factory()->create(['ticket_id' => $ticket->id, 'user_id' => $agent->id]);

    expect($comment->ticket->is($ticket))->toBeTrue()
        ->and($attachment->ticket->is($ticket))->toBeTrue()
        ->and($attachment->comment->is($comment))->toBeTrue()
        ->and($attachment->uploader->is($agent))->toBeTrue()
        ->and($ticket->attachments)->toHaveCount(1)
        ->and($draft->ticket->is($ticket))->toBeTrue()
        ->and($draft->requester->is($agent))->toBeTrue()
        ->and($draft->reviewer->is($agent))->toBeTrue()
        ->and($log->user->is($agent))->toBeTrue()
        ->and($log->ticket->is($ticket))->toBeTrue()
        ->and($log->suggestion->is($draft))->toBeTrue()
        ->and($activity->ticket->is($ticket))->toBeTrue()
        ->and($activity->user->is($agent))->toBeTrue();
});

test('comment scopes split public replies from internal notes', function () {
    TicketComment::factory()->create();
    TicketComment::factory()->internal()->aiAssisted()->create();

    expect(TicketComment::public()->count())->toBe(1)
        ->and(TicketComment::internal()->count())->toBe(1)
        ->and(TicketComment::internal()->first()->is_ai_assisted)->toBeTrue();
});

test('failed AI usage logs record the error', function () {
    $log = AiUsageLog::factory()->failed()->create();

    expect($log->status->value)->toBe('error')
        ->and($log->response)->toBeNull()
        ->and($log->error_message)->not->toBeEmpty();
});
