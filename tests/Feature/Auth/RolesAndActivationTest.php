<?php

use App\Enums\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('new registrations are customers and cannot choose their role', function () {
    $this->post('/register', [
        'name' => 'Sara',
        'email' => 'sara@example.com',
        'password' => 'Str0ng-Passw0rd!',
        'password_confirmation' => 'Str0ng-Passw0rd!',
        'role' => 'admin',
    ]);

    $user = User::where('email', 'sara@example.com')->firstOrFail();

    expect($user->role)->toBe(Role::Customer)
        ->and($user->is_active)->toBeTrue();
});

test('role and is_active are not mass assignable', function () {
    $user = User::factory()->create();

    $user->fill(['role' => 'admin', 'is_active' => false])->save();

    expect($user->fresh()->role)->toBe(Role::Customer)
        ->and($user->fresh()->is_active)->toBeTrue();
});

test('deactivated users cannot log in', function () {
    $user = User::factory()->inactive()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('a user deactivated mid-session is signed out on the next request', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/dashboard')->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('the shared auth prop exposes the role to the front end', function () {
    $this->actingAs(User::factory()->agent()->create())
        ->get('/agent')
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.role', 'agent')
            ->where('auth.user.is_active', true)
            ->missing('auth.user.password'));
});
