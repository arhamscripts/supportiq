<?php

use App\Enums\TicketStatus;
use App\Events\CommentPosted;
use App\Models\Ticket;
use App\Models\User;
use App\Services\CommentService;
use Illuminate\Support\Facades\Event;

/**
 * FR-14, FR-15: replying, closing and reopening.
 */
beforeEach(function () {
    $this->customer = User::factory()->customer()->create();
});

test('a customer replies to their ticket', function () {
    Event::fake([CommentPosted::class]);
    $ticket = Ticket::factory()->for($this->customer, 'customer')->create(['updated_at' => now()->subDay()]);

    $this->actingAs($this->customer)
        ->from(route('tickets.show', $ticket))
        ->post(route('tickets.comments.store', $ticket), ['body' => 'Here is the receipt number: 4471.'])
        ->assertRedirect(route('tickets.show', $ticket))
        ->assertSessionHasNoErrors();

    $comment = $ticket->comments()->sole();
    expect($comment)
        ->user_id->toBe($this->customer->id)
        ->is_internal->toBeFalse()
        ->is_ai_assisted->toBeFalse()
        ->and($ticket->fresh()->updated_at->isToday())->toBeTrue()
        ->and($ticket->fresh()->status)->toBe(TicketStatus::Open);

    Event::assertDispatched(CommentPosted::class, fn ($e) => $e->comment->is($comment));
});

test('a customer reply puts a waiting or resolved ticket back in the queue', function (TicketStatus $from) {
    $ticket = Ticket::factory()->for($this->customer, 'customer')->status($from)->create();

    $this->actingAs($this->customer)
        ->post(route('tickets.comments.store', $ticket), ['body' => 'Still broken, sorry.']);

    expect($ticket->fresh())
        ->status->toBe(TicketStatus::Open)
        ->resolved_at->toBeNull();
})->with([TicketStatus::WaitingOnCustomer, TicketStatus::Resolved]);

test('a customer reply leaves an in-progress ticket alone', function () {
    $ticket = Ticket::factory()->for($this->customer, 'customer')->status(TicketStatus::InProgress)->create();

    $this->actingAs($this->customer)->post(route('tickets.comments.store', $ticket), ['body' => 'Any news?']);

    expect($ticket->fresh()->status)->toBe(TicketStatus::InProgress);
});

test('replies are refused on closed tickets and on other customers\' tickets', function () {
    $closed = Ticket::factory()->for($this->customer, 'customer')->status(TicketStatus::Closed)->create();
    $other = Ticket::factory()->create();

    $this->actingAs($this->customer)
        ->post(route('tickets.comments.store', $closed), ['body' => 'Hello again'])
        ->assertForbidden();
    $this->actingAs($this->customer)
        ->post(route('tickets.comments.store', $other), ['body' => 'Hello there'])
        ->assertForbidden();

    expect($closed->comments()->count() + $other->comments()->count())->toBe(0);
});

test('an empty reply is rejected', function () {
    $ticket = Ticket::factory()->for($this->customer, 'customer')->create();

    $this->actingAs($this->customer)
        ->post(route('tickets.comments.store', $ticket), ['body' => '  '])
        ->assertSessionHasErrors('body');
});

test('only the first staff reply sets first_response_at', function () {
    $service = app(CommentService::class);
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->for($this->customer, 'customer')->create();

    $service->addReply($ticket, $this->customer, 'Customer follow-up');
    expect($ticket->fresh()->first_response_at)->toBeNull();

    $this->travel(5)->minutes();
    $first = $service->addReply($ticket->fresh(), $agent, 'Looking into it', aiAssisted: true);
    $firstResponse = $ticket->fresh()->first_response_at;

    $this->travel(1)->hour();
    $service->addReply($ticket->fresh(), $agent, 'Fixed now');

    expect($firstResponse->equalTo($first->created_at))->toBeTrue()
        ->and($ticket->fresh()->first_response_at->equalTo($firstResponse))->toBeTrue()
        ->and($first->is_ai_assisted)->toBeTrue();
});

test('a customer closes their ticket', function () {
    $ticket = Ticket::factory()->for($this->customer, 'customer')->create();

    $this->actingAs($this->customer)
        ->from(route('tickets.show', $ticket))
        ->post(route('tickets.close', $ticket))
        ->assertRedirect(route('tickets.show', $ticket))
        ->assertSessionHas('success', 'Ticket closed.');

    expect($ticket->fresh())
        ->status->toBe(TicketStatus::Closed)
        ->closed_at->not->toBeNull()
        ->resolved_at->not->toBeNull();
});

test('closing keeps an earlier resolved_at', function () {
    $ticket = Ticket::factory()->for($this->customer, 'customer')->status(TicketStatus::Resolved)->create();
    $resolvedAt = $ticket->resolved_at;

    $this->travel(2)->days();
    $this->actingAs($this->customer)->post(route('tickets.close', $ticket));

    expect($ticket->fresh()->resolved_at->equalTo($resolvedAt))->toBeTrue();
});

test('a customer reopens a closed ticket', function () {
    $ticket = Ticket::factory()->for($this->customer, 'customer')->status(TicketStatus::Closed)->create();

    $this->actingAs($this->customer)
        ->post(route('tickets.reopen', $ticket))
        ->assertSessionHas('success', 'Ticket reopened.');

    expect($ticket->fresh())
        ->status->toBe(TicketStatus::Open)
        ->closed_at->toBeNull()
        ->resolved_at->toBeNull();
});

test('close and reopen follow the ticket state and ownership', function () {
    $open = Ticket::factory()->for($this->customer, 'customer')->create();
    $closed = Ticket::factory()->for($this->customer, 'customer')->status(TicketStatus::Closed)->create();
    $other = Ticket::factory()->create();

    $this->actingAs($this->customer);
    $this->post(route('tickets.reopen', $open))->assertForbidden();
    $this->post(route('tickets.close', $closed))->assertForbidden();
    $this->post(route('tickets.close', $other))->assertForbidden();

    expect($other->fresh()->status)->toBe(TicketStatus::Open);
});
