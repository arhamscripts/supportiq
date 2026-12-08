<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Notifications\NewTicketNotification;
use App\Notifications\TicketAssignedNotification;
use App\Notifications\TicketReplyNotification;
use App\Notifications\TicketStatusChangedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Phase 3: queue (FR-20), workspace (FR-21–23), activity log (FR-62, T-13),
 * notifications (FR-60–61, T-12), users (FR-04) and categories.
 */
beforeEach(function () {
    $this->agent = User::factory()->agent()->create();
    $this->admin = User::factory()->admin()->create();
    $this->customer = User::factory()->customer()->create();
});

test('the queue filters, searches and stays within 10 queries', function () {
    $urgent = Ticket::factory()->assignedTo($this->agent)->create(['priority' => TicketPriority::Urgent, 'subject' => 'INVOICE wrong']);
    Ticket::factory()->count(24)->create(['priority' => TicketPriority::Low]);
    Ticket::factory()->status(TicketStatus::Closed)->create();

    DB::enableQueryLog();
    $this->actingAs($this->agent)->get(route('agent.tickets.index'))
        ->assertInertia(fn (Assert $page) => $page->component('Agent/Tickets/Index')->where('tickets.meta.total', 25));
    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(10);

    foreach ([['priority' => 'urgent'], ['assignee' => 'me'], ['q' => 'invoice'], ['sort' => 'priority']] as $query) {
        $this->actingAs($this->agent)->get(route('agent.tickets.index', $query))
            ->assertInertia(fn (Assert $page) => $page->where('tickets.data.0.id', $urgent->id));
    }

    $this->actingAs($this->agent)->get(route('agent.tickets.index', ['status' => 'bogus', 'sort' => 'x']))
        ->assertInertia(fn (Assert $page) => $page->where('filters.status', 'active')->where('filters.sort', 'updated'));
});

test('the agent dashboard shows my counts and unassigned tickets', function () {
    Ticket::factory()->assignedTo($this->agent)->create();
    $unassigned = Ticket::factory()->create(['priority' => TicketPriority::Urgent]);

    $this->actingAs($this->agent)->get(route('agent.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Agent/Dashboard')
            ->where('counts.open', 1)
            ->where('unassignedCount', 1)
            ->where('unassigned.0.id', $unassigned->id)
            ->has('mine', 1));
});

test('the workspace shows internal notes, the customer email and activity', function () {
    $ticket = Ticket::factory()->for($this->customer, 'customer')->create();
    TicketComment::factory()->for($ticket)->internal()->create();

    $this->actingAs($this->agent)->get(route('agent.tickets.show', $ticket))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Agent/Tickets/Show')
            ->has('ticket.comments', 1)
            ->where('ticket.customer.email', $this->customer->email)
            ->where('activity.0.description', 'created the ticket')
            ->where('can.delete', false));
});

test('a status change is logged and notifies the customer and assignee (T-12, T-13)', function () {
    Notification::fake();
    $other = User::factory()->agent()->create();
    $ticket = Ticket::factory()->for($this->customer, 'customer')->assignedTo($other)->create();

    $this->actingAs($this->agent)
        ->patch(route('agent.tickets.update', $ticket), ['status' => 'resolved'])
        ->assertSessionHas('success');

    expect($ticket->fresh())->status->toBe(TicketStatus::Resolved)->resolved_at->not->toBeNull();
    $this->assertDatabaseHas('activity_logs', ['ticket_id' => $ticket->id, 'user_id' => $this->agent->id, 'action' => 'status_changed']);
    Notification::assertSentTo([$this->customer, $other], TicketStatusChangedNotification::class);
    Notification::assertNotSentTo($this->agent, TicketStatusChangedNotification::class);
});

test('assigning notifies the new assignee, but not when assigning yourself', function () {
    Notification::fake();
    $other = User::factory()->agent()->create();
    $ticket = Ticket::factory()->create();

    $this->actingAs($this->agent)->patch(route('agent.tickets.update', $ticket), ['assigned_to' => $other->id]);
    Notification::assertSentTo($other, TicketAssignedNotification::class);

    $this->actingAs($this->agent)->patch(route('agent.tickets.update', $ticket), ['assigned_to' => $this->agent->id]);
    Notification::assertNotSentTo($this->agent, TicketAssignedNotification::class);

    $this->actingAs($this->agent)->get(route('agent.tickets.show', $ticket))
        ->assertInertia(fn (Assert $page) => $page->where('activity.0.description', "reassigned the ticket from {$other->name} to themselves"));

    $this->actingAs($this->agent)
        ->patch(route('agent.tickets.update', $ticket), ['assigned_to' => $this->customer->id])
        ->assertSessionHasErrors('assigned_to');
});

test('staff replies and internal notes reach the right people', function () {
    Notification::fake();
    $ticket = Ticket::factory()->for($this->customer, 'customer')->assignedTo($this->agent)->create();
    $colleague = User::factory()->agent()->create();

    $this->actingAs($colleague)->post(route('agent.tickets.comments.store', $ticket), ['body' => 'Looking now', 'internal' => true]);
    Notification::assertSentTo($this->agent, TicketReplyNotification::class);
    Notification::assertNotSentTo($this->customer, TicketReplyNotification::class);
    expect($ticket->fresh()->first_response_at)->toBeNull();

    $this->actingAs($this->agent)->post(route('agent.tickets.comments.store', $ticket), ['body' => 'Fixed it']);
    Notification::assertSentTo($this->customer, TicketReplyNotification::class);
    expect($ticket->fresh()->first_response_at)->not->toBeNull();

    $ticket->update(['status' => TicketStatus::Closed]);
    $this->actingAs($this->agent)->post(route('agent.tickets.comments.store', $ticket), ['body' => 'Hello'])->assertForbidden();
    $this->actingAs($this->agent)->post(route('agent.tickets.comments.store', $ticket), ['body' => 'Note', 'internal' => true])->assertRedirect();
});

test('a new ticket notifies active admins only', function () {
    Notification::fake();
    $inactive = User::factory()->admin()->inactive()->create();

    $this->actingAs($this->customer)->post(route('tickets.store'), [
        'subject' => 'Help please', 'description' => 'Something is broken here.', 'category_id' => Category::factory()->create()->id,
    ]);

    Notification::assertSentTo($this->admin, NewTicketNotification::class);
    Notification::assertNotSentTo([$inactive, $this->agent], NewTicketNotification::class);
});

test('the bell counts unread notifications and opening one marks it read', function () {
    $ticket = Ticket::factory()->for($this->customer, 'customer')->create();
    $this->actingAs($this->agent)->patch(route('agent.tickets.update', $ticket), ['status' => 'in_progress']);
    $notification = $this->customer->notifications()->sole();

    $this->actingAs($this->customer)->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Notifications/Index')
            ->where('notifications.unread', 1)
            ->missing('notificationsPreview')
            ->where('items.data.0.message', "{$ticket->reference} is now in progress"));

    $this->actingAs($this->agent)->post(route('notifications.open', $notification->id))->assertNotFound();
    $this->actingAs($this->customer)->post(route('notifications.open', $notification->id))
        ->assertRedirect(route('tickets.show', $ticket, absolute: false));
    expect($notification->fresh()->read_at)->not->toBeNull();

    $this->actingAs($this->customer)->post(route('notifications.read-all'))->assertSessionHas('success');
});

test('admins change roles and deactivate users, which releases their tickets', function () {
    $ticket = Ticket::factory()->assignedTo($this->agent)->create();

    $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'agent']))
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Users/Index')->has('users.data', 1));

    $this->actingAs($this->admin)->post(route('admin.users.deactivate', $this->agent))->assertSessionHas('success');
    expect($this->agent->fresh()->is_active)->toBeFalse()->and($ticket->fresh()->assigned_to)->toBeNull();

    $this->actingAs($this->admin)->post(route('admin.users.activate', $this->agent));
    $this->actingAs($this->admin)->patch(route('admin.users.role', $this->agent), ['role' => 'admin']);
    expect($this->agent->fresh()->isAdmin())->toBeTrue();

    $this->actingAs($this->admin)->patch(route('admin.users.role', $this->admin), ['role' => 'customer'])->assertForbidden();
    $this->actingAs($this->admin)->post(route('admin.users.deactivate', $this->admin))->assertForbidden();
});

test('admins manage categories; used ones cannot be deleted', function () {
    $this->actingAs($this->admin)->post(route('admin.categories.store'), ['name' => 'Shipping'])->assertSessionHas('success');
    $category = Category::where('slug', 'shipping')->sole();

    $this->actingAs($this->admin)->post(route('admin.categories.store'), ['name' => 'Shipping!'])->assertSessionHasErrors('slug');
    $this->actingAs($this->admin)->patch(route('admin.categories.update', $category), ['name' => 'Delivery']);
    expect($category->fresh())->name->toBe('Delivery')->slug->toBe('shipping');

    Ticket::factory()->create(['category_id' => $category->id]);
    $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category))->assertSessionHas('error');
    expect($category->fresh())->not->toBeNull();

    $unused = Category::factory()->create();
    $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $unused))->assertSessionHas('success');
    expect(Category::find($unused->id))->toBeNull();
});

test('only admins delete tickets, and it is logged', function () {
    $ticket = Ticket::factory()->create();

    $this->actingAs($this->agent)->delete(route('agent.tickets.destroy', $ticket))->assertForbidden();
    $this->actingAs($this->admin)->delete(route('agent.tickets.destroy', $ticket))->assertRedirect(route('agent.tickets.index'));

    expect(Ticket::withTrashed()->find($ticket->id)->trashed())->toBeTrue();
    $this->assertDatabaseHas('activity_logs', ['ticket_id' => $ticket->id, 'action' => 'deleted']);
});

test('the timeline says "themselves" when agents assign a ticket to themselves', function () {
    $ticket = Ticket::factory()->create();

    $this->actingAs($this->agent)->patch(route('agent.tickets.update', $ticket), ['assigned_to' => $this->agent->id]);
    $this->actingAs($this->agent)->patch(route('agent.tickets.update', $ticket), ['assigned_to' => null]);

    $this->actingAs($this->agent)->get(route('agent.tickets.show', $ticket))
        ->assertInertia(fn (Assert $page) => $page
            ->where('activity.0.description', "unassigned {$this->agent->name}")
            ->where('activity.1.description', 'assigned the ticket to themselves'));
});
