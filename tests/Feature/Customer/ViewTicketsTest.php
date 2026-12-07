<?php

use App\Enums\TicketStatus;
use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * FR-12, FR-13, T-01, T-02: what a customer can see.
 */
beforeEach(function () {
    $this->customer = User::factory()->customer()->create();
});

test('the ticket list shows only the customer\'s own tickets, newest activity first', function () {
    $older = Ticket::factory()->for($this->customer, 'customer')->create(['updated_at' => now()->subDay()]);
    $newer = Ticket::factory()->for($this->customer, 'customer')->create();
    Ticket::factory()->count(3)->create();

    $this->actingAs($this->customer)
        ->get(route('tickets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Customer/Tickets/Index')
            ->has('tickets.data', 2)
            ->where('tickets.data.0.id', $newer->id)
            ->where('tickets.data.1.id', $older->id)
            ->where('tickets.data.0.status', ['value' => 'open', 'label' => 'Open'])
            ->missing('tickets.data.0.description')
            ->where('tickets.meta.total', 2));
});

test('the ticket list is paginated', function () {
    Ticket::factory()->count(30)->for($this->customer, 'customer')->create();

    $this->actingAs($this->customer)
        ->get(route('tickets.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 5)
            ->where('tickets.meta.current_page', 2)
            ->where('tickets.meta.last_page', 2));
});

test('the ticket list runs a fixed number of queries (no N+1)', function () {
    Ticket::factory()->count(25)->for($this->customer, 'customer')->create();

    DB::enableQueryLog();
    $this->actingAs($this->customer)->get(route('tickets.index'))->assertOk();

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(10);
});

test('a customer cannot open another customer\'s ticket (T-01)', function () {
    $ticket = Ticket::factory()->create();

    $this->actingAs($this->customer)->get(route('tickets.show', $ticket))->assertForbidden();
});

test('the ticket page never sends internal notes to the customer (T-02)', function () {
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->for($this->customer, 'customer')->create();
    $reply = TicketComment::factory()->for($ticket)->for($agent, 'author')->aiAssisted()->create(['created_at' => now()->subHour()]);
    $note = TicketComment::factory()->for($ticket)->for($agent, 'author')->internal()->create(['body' => 'SECRET NOTE']);
    $mine = TicketComment::factory()->for($ticket)->for($this->customer, 'author')->create();
    $ticketFile = Attachment::factory()->for($ticket)->create();
    Attachment::factory()->for($ticket)->create(['comment_id' => $note->id]);

    $this->actingAs($this->customer)
        ->get(route('tickets.show', $ticket))
        ->assertOk()
        ->assertDontSee('SECRET NOTE')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Customer/Tickets/Show')
            ->where('ticket.description', $ticket->description)
            ->has('ticket.attachments', 1)
            ->where('ticket.attachments.0.id', $ticketFile->id)
            ->missing('ticket.attachments.0.path')
            ->has('ticket.comments', 2)
            ->where('ticket.comments.0.id', $reply->id)
            ->where('ticket.comments.0.author.is_staff', true)
            ->missing('ticket.comments.0.is_ai_assisted')
            ->where('ticket.comments.1.id', $mine->id)
            ->where('can', ['reply' => true, 'close' => true, 'reopen' => false]));
});

test('staff load internal notes through the same service', function () {
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->create();
    TicketComment::factory()->for($ticket)->for($agent, 'author')->internal()->create();
    TicketComment::factory()->for($ticket)->for($agent, 'author')->create();

    $service = app(TicketService::class);

    expect($service->conversationFor($ticket, $agent)->comments)->toHaveCount(2)
        ->and($service->conversationFor($ticket->fresh(), User::find($ticket->customer_id))->comments)->toHaveCount(1);
});

test('a closed ticket offers reopen instead of reply', function () {
    $ticket = Ticket::factory()->for($this->customer, 'customer')->status(TicketStatus::Closed)->create();

    $this->actingAs($this->customer)
        ->get(route('tickets.show', $ticket))
        ->assertInertia(fn (Assert $page) => $page
            ->where('can', ['reply' => false, 'close' => false, 'reopen' => true])
            ->where('ticket.status.value', 'closed'));
});

test('the customer dashboard shows counts by status and recent tickets', function () {
    Ticket::factory()->count(2)->for($this->customer, 'customer')->create();
    Ticket::factory()->for($this->customer, 'customer')->status(TicketStatus::WaitingOnCustomer)->create();
    Ticket::factory()->for($this->customer, 'customer')->status(TicketStatus::Closed)->create();
    Ticket::factory()->count(5)->create();

    $this->actingAs($this->customer)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('counts', [
                'open' => 2,
                'in_progress' => 0,
                'waiting_on_customer' => 1,
                'resolved' => 0,
                'closed' => 1,
            ])
            ->has('recent', 4));
});
