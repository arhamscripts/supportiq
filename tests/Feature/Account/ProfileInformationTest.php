<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

test('the Fortify profile-information route updates the name but never the role', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put('/user/profile-information', [
            'name' => 'Sara Iqbal',
            'email' => $user->email,
            'role' => 'admin',
            'is_active' => false,
        ])
        ->assertSessionHasNoErrors();

    $user->refresh();

    expect($user->name)->toBe('Sara Iqbal')
        ->and($user->role)->toBe(Role::Customer)
        ->and($user->is_active)->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull();
});

test('changing email through Fortify requires verifying the new address', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put('/user/profile-information', ['name' => $user->name, 'email' => 'new@example.com'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->email)->toBe('new@example.com')
        ->and($user->fresh()->email_verified_at)->toBeNull();

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('uploading a new profile photo stores it and removes the previous one', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $upload = fn () => $this->actingAs($user)->patch('/account/profile', [
        'name' => $user->name,
        'email' => $user->email,
        // A real 1x1 PNG, so the test does not need the GD extension.
        'photo' => UploadedFile::fake()->createWithContent('avatar.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='
        )),
    ])->assertSessionHasNoErrors();

    $upload();
    $first = $user->fresh()->profile_photo_path;
    Storage::disk('public')->assertExists($first);

    $upload();
    $second = $user->fresh()->profile_photo_path;

    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);
    expect($user->fresh()->profile_photo_url)->toEndWith('storage/'.$second);
});
