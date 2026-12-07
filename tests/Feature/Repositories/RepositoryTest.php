<?php

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\TicketRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Eloquent\EloquentTicketRepository;

test('interfaces resolve to the Eloquent implementations', function () {
    expect(app(TicketRepositoryInterface::class))->toBeInstanceOf(EloquentTicketRepository::class);
});

test('ticket create returns the reference and defaults', function () {
    $customer = User::factory()->create();

    $ticket = app(TicketRepositoryInterface::class)->create([
        'customer_id' => $customer->id,
        'subject' => 'Cannot log in',
        'description' => 'Password reset link expired.',
    ]);

    expect($ticket->reference)->toStartWith('SIQ-')
        ->and($ticket->status->value)->toBe('open')
        ->and($ticket->priority->value)->toBe('medium');
});

test('ticket update persists the given attributes', function () {
    $ticket = Ticket::factory()->create(['subject' => 'Old subject']);

    $updated = app(TicketRepositoryInterface::class)->update($ticket, ['subject' => 'New subject']);

    expect($updated->subject)->toBe('New subject')
        ->and($ticket->fresh()->subject)->toBe('New subject');
});

test('paginateForCustomer returns only that customer\'s tickets, newest first, eager-loaded', function () {
    $customer = User::factory()->create();
    $older = Ticket::factory()->create(['customer_id' => $customer->id, 'created_at' => now()->subDay()]);
    $newer = Ticket::factory()->create(['customer_id' => $customer->id]);
    Ticket::factory()->create();

    $page = app(TicketRepositoryInterface::class)->paginateForCustomer($customer, 25);

    expect($page->total())->toBe(2)
        ->and($page->pluck('id')->all())->toBe([$newer->id, $older->id])
        ->and($page->first()->relationLoaded('category'))->toBeTrue()
        ->and($page->first()->relationLoaded('assignee'))->toBeTrue();
});

test('categories are listed by name and found by slug', function () {
    Category::factory()->create(['name' => 'Technical', 'slug' => 'technical']);
    Category::factory()->create(['name' => 'Billing', 'slug' => 'billing']);

    $repo = app(CategoryRepositoryInterface::class);

    expect($repo->all()->pluck('name')->all())->toBe(['Billing', 'Technical'])
        ->and($repo->findBySlug('technical')?->name)->toBe('Technical')
        ->and($repo->findBySlug('missing'))->toBeNull();
});

test('assignable staff excludes customers and deactivated accounts', function () {
    $agent = User::factory()->agent()->create(['name' => 'Bilal']);
    $admin = User::factory()->admin()->create(['name' => 'Hina']);
    User::factory()->agent()->inactive()->create();
    User::factory()->customer()->create();

    expect(app(UserRepositoryInterface::class)->assignableStaff()->pluck('id')->all())
        ->toBe([$agent->id, $admin->id]);
});
