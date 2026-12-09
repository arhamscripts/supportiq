<?php

use App\Models\ActivityLog;
use App\Models\AiUsageLog;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

/*
| AI usage log (FR-45) and global activity log (FR-62), both admin only.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00:00'));
    $this->admin = User::factory()->admin()->create();
});

test('the AI usage log lists calls newest first without their prompts', function () {
    $ticket = Ticket::factory()->create();
    AiUsageLog::factory()->create(['operation' => 'triage', 'ticket_id' => $ticket->id, 'total_tokens' => 1000, 'latency_ms' => 1000, 'created_at' => '2026-12-09 10:00:00']);
    AiUsageLog::factory()->failed()->create(['operation' => 'reply_agent', 'user_id' => $this->admin->id, 'total_tokens' => 0, 'latency_ms' => 3000, 'created_at' => '2026-12-10 10:00:00']);
    AiUsageLog::factory()->create(['created_at' => '2026-10-01 10:00:00']); // outside the last 30 days

    $this->actingAs($this->admin)
        ->get(route('admin.ai-logs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/AiLogs/Index')
            ->has('logs.data', 2)
            ->where('logs.data.0.operation_label', 'Reply agent')
            ->where('logs.data.0.status', 'error')
            ->where('logs.data.0.user.name', $this->admin->name)
            ->where('logs.data.1.ticket.reference', $ticket->reference)
            ->missing('logs.data.0.prompt')
            ->where('summary', ['calls' => 2, 'errors' => 1, 'tokens' => 1000, 'average_latency_ms' => 2000])
            ->where('selected', null)
            ->has('operations', 4));
});

test('the AI usage log filters by operation and status', function () {
    AiUsageLog::factory()->create(['operation' => 'triage']);
    AiUsageLog::factory()->failed()->create(['operation' => 'triage']);
    AiUsageLog::factory()->create(['operation' => 'embedding']);

    $this->actingAs($this->admin)
        ->get(route('admin.ai-logs.index', ['operation' => 'triage', 'status' => 'error']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.status', 'error')
            ->where('filters.operation', 'triage')
            ->where('filters.status', 'error')
            ->where('summary.calls', 1));

    // Unknown values are ignored rather than failing.
    $this->actingAs($this->admin)
        ->get(route('admin.ai-logs.index', ['operation' => 'drop table', 'status' => 'maybe']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 3)
            ->where('filters.operation', '')
            ->where('filters.status', ''));
});

test('the drawer loads one call with its prompt and response', function () {
    $log = AiUsageLog::factory()->failed()->create(['prompt' => '{"messages": []}', 'prompt_tokens' => 900, 'error_message' => str_repeat('Long error. ', 30)]);

    $this->actingAs($this->admin)
        ->get(route('admin.ai-logs.index', ['log' => $log->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selected.id', $log->id)
            ->where('selected.prompt', '{"messages": []}')
            ->where('selected.prompt_tokens', 900)
            ->where('selected.response', null)
            // The full error in the drawer; the list shortens it.
            ->where('selected.error', $log->error_message)
            ->where('logs.data.0.error', fn (string $error) => mb_strlen($error) <= 161));

    $this->actingAs($this->admin)
        ->get(route('admin.ai-logs.index', ['log' => 'abc']))
        ->assertInertia(fn (Assert $page) => $page->where('selected', null));
});

test('the activity log shows every ticket change with its ticket', function () {
    $ticket = Ticket::factory()->create();
    $deleted = Ticket::factory()->create();
    ActivityLog::query()->delete(); // the observer's "created" entries
    ActivityLog::factory()->create(['ticket_id' => $ticket->id, 'created_at' => '2026-12-09 10:00:00']);
    $deleted->delete(); // the observer logs "deleted"

    $this->actingAs($this->admin)
        ->get(route('admin.activity.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Activity/Index')
            ->has('activities.data', 2)
            ->where('activities.data.0.description', 'deleted the ticket')
            ->where('activities.data.0.ticket.deleted', true)
            ->where('activities.data.1.ticket.reference', $ticket->reference)
            ->where('activities.data.1.ticket.deleted', false)
            ->where('actors.0', ['value' => 'system', 'label' => 'System (AI jobs)'])
            ->has('types', 7));
});

test('the activity log filters by change, actor and ticket', function () {
    $agent = User::factory()->agent()->create();
    $first = Ticket::factory()->create();
    $second = Ticket::factory()->create();
    ActivityLog::query()->delete(); // the observer's "created" entries
    ActivityLog::factory()->create(['ticket_id' => $first->id, 'user_id' => $agent->id, 'action' => 'status_changed']);
    ActivityLog::factory()->create(['ticket_id' => $first->id, 'user_id' => null, 'action' => 'ai_triage_accepted', 'old_values' => null, 'new_values' => null]);
    ActivityLog::factory()->create(['ticket_id' => $second->id, 'user_id' => $agent->id, 'action' => 'ai_draft_discarded', 'old_values' => null, 'new_values' => ['reason' => 'Wrong tone']]);

    $count = fn (array $query) => $this->actingAs($this->admin)
        ->get(route('admin.activity.index', $query))
        ->viewData('page')['props']['activities']['data'];

    expect($count(['type' => 'ai']))->toHaveCount(2)
        ->and($count(['actor' => 'system']))->toHaveCount(1)
        ->and($count(['actor' => (string) $agent->id]))->toHaveCount(2)
        ->and($count(['ticket' => (string) $second->id]))->toHaveCount(1)
        ->and($count(['ticket' => $first->reference]))->toHaveCount(2)
        ->and($count(['type' => 'ai', 'actor' => (string) $agent->id]))->toHaveCount(1)
        // Unknown values are ignored.
        ->and($count(['type' => 'nope', 'actor' => 'x1']))->toHaveCount(3);
});

test('only admins can open the AI usage log and activity log (T-16)', function () {
    $log = AiUsageLog::factory()->create();

    foreach ([User::factory()->customer()->create(), User::factory()->agent()->create()] as $user) {
        $this->actingAs($user)->get(route('admin.ai-logs.index', ['log' => $log->id]))->assertForbidden();
        $this->actingAs($user)->get(route('admin.activity.index'))->assertForbidden();
    }
});
