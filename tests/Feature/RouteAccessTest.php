<?php

use App\Models\User;

/**
 * Role middleware on every PRD §10 route (FR-03, NFR-01).
 * [uri, customer, agent, admin] → expected HTTP status.
 */
dataset('role routes', [
    'my tickets' => ['/tickets', 200, 403, 403],
    'new ticket' => ['/tickets/create', 200, 403, 403],
    'agent dashboard' => ['/agent', 403, 200, 403],
    'ticket queue' => ['/agent/tickets', 403, 200, 200],
    'knowledge base' => ['/kb', 403, 200, 200],
    'analytics' => ['/admin/analytics', 403, 403, 200],
    'users' => ['/admin/users', 403, 403, 200],
    'categories' => ['/admin/categories', 403, 403, 200],
    'ai logs' => ['/admin/ai-logs', 403, 403, 200],
    'activity log' => ['/admin/activity', 403, 403, 200],
    'notifications' => ['/notifications', 200, 200, 200],
]);

test('each role reaches only its own pages', function (string $uri, int $customer, int $agent, int $admin) {
    $this->actingAs(User::factory()->customer()->create())->get($uri)->assertStatus($customer);
    $this->actingAs(User::factory()->agent()->create())->get($uri)->assertStatus($agent);
    $this->actingAs(User::factory()->admin()->create())->get($uri)->assertStatus($admin);
})->with('role routes');

test('guests are redirected to login', function (string $uri) {
    $this->get($uri)->assertRedirect(route('login'));
})->with([
    '/dashboard', '/tickets', '/agent', '/agent/tickets', '/kb', '/admin/analytics', '/notifications',
]);

test('the dashboard sends each role to its home page', function () {
    $this->actingAs(User::factory()->customer()->create())->get('/dashboard')->assertOk();
    $this->actingAs(User::factory()->agent()->create())->get('/dashboard')->assertRedirect(route('agent.dashboard'));
    $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertRedirect(route('admin.analytics'));
});
