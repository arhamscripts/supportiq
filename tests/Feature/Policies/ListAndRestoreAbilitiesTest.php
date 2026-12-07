<?php

use App\Models\Category;
use App\Models\KbArticle;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('everyone signed in may list tickets and categories', function () {
    foreach ([User::factory()->customer()->create(), User::factory()->agent()->create()] as $user) {
        expect($user->can('viewAny', Ticket::class))->toBeTrue()
            ->and($user->can('viewAny', Category::class))->toBeTrue();
    }
});

test('only admins edit categories and restore deleted tickets', function () {
    $agent = User::factory()->agent()->create();
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $ticket = Ticket::factory()->create();

    expect($agent->can('update', $category))->toBeFalse()
        ->and($admin->can('update', $category))->toBeTrue()
        ->and($agent->can('restore', $ticket))->toBeFalse()
        ->and($admin->can('restore', $ticket))->toBeTrue();
});

test('the KB is listable by guests, but only staff manage drafts', function () {
    expect(Gate::forUser(null)->allows('viewAny', KbArticle::class))->toBeTrue()
        ->and(User::factory()->customer()->create()->can('manage', KbArticle::class))->toBeFalse()
        ->and(User::factory()->agent()->create()->can('manage', KbArticle::class))->toBeTrue();
});
