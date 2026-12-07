<?php

use App\Enums\Role;
use App\Models\Category;
use App\Models\KbArticle;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\CategorySeeder;

test('the database seeder builds the demo dataset', function () {
    $this->seed();

    expect(Category::pluck('slug')->sort()->values()->all())
        ->toBe(['account', 'billing', 'feature-request', 'other', 'technical'])
        ->and(User::where('role', Role::Customer)->count())->toBe(3)
        ->and(User::where('role', Role::Agent)->count())->toBe(3)
        ->and(User::where('role', Role::Admin)->count())->toBe(3)
        ->and(Ticket::count())->toBe(60)
        ->and(KbArticle::count())->toBe(15)
        ->and(KbArticle::published()->count())->toBe(12);

    // Every assigned ticket has its first agent reply recorded, never in the future.
    Ticket::whereNotNull('assigned_to')->get()->each(function (Ticket $ticket) {
        expect($ticket->first_response_at)->not->toBeNull()
            ->and($ticket->first_response_at->isPast())->toBeTrue()
            ->and($ticket->first_response_at->gte($ticket->created_at))->toBeTrue();
    });
});

test('seeding twice does not duplicate categories, users or demo data', function () {
    $this->seed();
    $this->seed();

    expect(Category::count())->toBe(count(CategorySeeder::CATEGORIES))
        ->and(User::count())->toBe(9)
        ->and(Ticket::count())->toBe(60);
});
