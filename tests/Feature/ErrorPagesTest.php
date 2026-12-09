<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
| Friendly error pages (PRD §10 page 19, NFR-10).
*/

test('an unknown page shows the friendly 404 page', function () {
    $this->get('/no-such-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
});

test('a missing ticket shows the friendly 404 page', function () {
    $this->actingAs(User::factory()->agent()->create())
        ->get(route('agent.tickets.show', 999999))
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
});

test('a page the role cannot open shows the friendly 403 page', function () {
    $this->actingAs(User::factory()->agent()->create())
        ->get(route('admin.users.index'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 403));
});

test('server errors show the friendly page only when debug is off', function () {
    Route::get('/test-boom', fn () => throw new RuntimeException('Boom'))->middleware('web');
    Route::get('/test-maintenance', fn () => throw new HttpException(503))->middleware('web');

    config(['app.debug' => false]);
    $this->get('/test-boom')
        ->assertStatus(500)
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 500));
    $this->get('/test-maintenance')
        ->assertStatus(503)
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 503));

    // In debug mode developers keep Laravel's full error page.
    config(['app.debug' => true]);
    expect($this->get('/test-boom')->assertStatus(500)->headers->get('X-Inertia'))->toBeNull();
});

test('JSON requests keep a JSON error', function () {
    $this->getJson('/no-such-page')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});

test('an expired page sends the user back with a message', function () {
    Route::post('/test-expired', fn () => abort(419))->middleware('web');

    $this->from('/help')
        ->post('/test-expired')
        ->assertRedirect('/help')
        ->assertSessionHas('error', 'The page expired. Please try again.');
});
