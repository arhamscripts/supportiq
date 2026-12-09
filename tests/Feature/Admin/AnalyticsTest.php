<?php

use App\Enums\AiSuggestionStatus;
use App\Enums\TicketStatus;
use App\Models\AiSuggestion;
use App\Models\AiUsageLog;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Support\DateRange;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Admin analytics (FR-70–74, M1–M3, T-14–T-16). Fixtures use fixed
| timestamps, so every expected number below is worked out by hand.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00:00'));
    $this->admin = User::factory()->admin()->create();
    $this->week = DateRange::fromArray(['range' => '7d']);
});

function ticketAt(string $createdAt, array $attributes = []): Ticket
{
    return Ticket::factory()->create(['created_at' => $createdAt, 'updated_at' => $createdAt, ...$attributes]);
}

function dashboard(DateRange $range): array
{
    return app(AnalyticsService::class)->dashboard($range);
}

test('average and median first-response time match hand-computed values (T-14)', function () {
    // 30 min, 90 min and 4 h: average 2 h (7,200 s), median 90 min (5,400 s).
    ticketAt('2026-12-05 09:00:00', ['first_response_at' => '2026-12-05 09:30:00']);
    ticketAt('2026-12-06 10:00:00', ['first_response_at' => '2026-12-06 11:30:00']);
    ticketAt('2026-12-07 08:00:00', ['first_response_at' => '2026-12-07 12:00:00']);
    ticketAt('2026-12-08 08:00:00'); // not answered yet

    // Left out: created before the range, and a deleted ticket.
    ticketAt('2026-11-20 08:00:00', ['first_response_at' => '2026-11-22 08:00:00']);
    ticketAt('2026-12-08 08:00:00', ['first_response_at' => '2026-12-09 08:00:00'])->delete();

    expect(dashboard($this->week)['first_response'])->toBe([
        'answered' => 3,
        'unanswered' => 1,
        'average_seconds' => 7200.0,
        'median_seconds' => 5400.0,
    ]);
});

test('first-response time is empty when nothing was answered', function () {
    ticketAt('2026-12-08 08:00:00');

    expect(dashboard($this->week)['first_response'])->toBe([
        'answered' => 0,
        'unanswered' => 1,
        'average_seconds' => null,
        'median_seconds' => null,
    ]);
});

test('draft acceptance is approved drafts over generated drafts (T-15)', function () {
    $draft = fn (AiSuggestionStatus $status, array $attributes = []) => AiSuggestion::factory()->reply()->status($status)
        ->create(['created_at' => '2026-12-08 10:00:00', ...$attributes]);

    collect(range(1, 3))->each(fn () => $draft(AiSuggestionStatus::Accepted));
    $draft(AiSuggestionStatus::Edited);
    $draft(AiSuggestionStatus::Rejected);
    $draft(AiSuggestionStatus::Rejected);
    $draft(AiSuggestionStatus::Pending); // ready, waiting for review
    $draft(AiSuggestionStatus::Pending);
    $draft(AiSuggestionStatus::Pending, ['payload' => null]); // still running
    $draft(AiSuggestionStatus::Failed, ['payload' => ['error' => 'Timed out']]);
    $draft(AiSuggestionStatus::Accepted, ['created_at' => '2026-11-01 10:00:00']); // outside the range

    // 4 approved (3 as is + 1 edited) of 8 generated (failed and running produced nothing).
    expect(dashboard($this->week)['drafts'])->toBe([
        'outcomes' => ['accepted' => 3, 'edited' => 1, 'rejected' => 2, 'waiting' => 2, 'running' => 1, 'failed' => 1],
        'generated' => 8,
        'approved' => 4,
        'rate' => 50.0,
    ]);
});

test('triage acceptance and the category kept rate (T-15, M2)', function () {
    $billing = Category::factory()->create(['slug' => 'billing-x']);
    $account = Category::factory()->create(['slug' => 'account-x']);
    $triage = fn (AiSuggestionStatus $status, array $payload) => AiSuggestion::factory()->status($status)
        ->create(['created_at' => '2026-12-08 10:00:00', 'payload' => ['category' => 'billing-x', 'priority' => 'low', 'summary' => 'A summary.', ...$payload]]);

    $triage(AiSuggestionStatus::Accepted, []);
    $triage(AiSuggestionStatus::Accepted, []);
    // Edited, category kept (only the priority changed).
    $triage(AiSuggestionStatus::Edited, ['applied' => ['category_id' => $billing->id, 'priority' => 'high', 'summary' => 'A summary.']]);
    // Edited, category corrected.
    $triage(AiSuggestionStatus::Edited, ['applied' => ['category_id' => $account->id, 'priority' => 'low', 'summary' => 'A summary.']]);
    $triage(AiSuggestionStatus::Rejected, []);

    $stats = dashboard($this->week)['triage'];

    // 4 applied of 5 generated; category kept on 3 of 5 reviewed.
    expect($stats['rate'])->toBe(80.0)
        ->and($stats['approved'])->toBe(4)
        ->and($stats['generated'])->toBe(5)
        ->and($stats['category_kept'])->toBe(['reviewed' => 5, 'kept' => 3, 'rate' => 60.0]);
});

test('acceptance rates are null when the AI produced nothing', function () {
    $stats = dashboard($this->week);

    expect($stats['drafts']['rate'])->toBeNull()
        ->and($stats['triage']['rate'])->toBeNull()
        ->and($stats['triage']['category_kept']['rate'])->toBeNull()
        ->and($stats['triage']['timing']['rate'])->toBeNull();
});

test('triage timing counts tickets triaged within 30 seconds (M1)', function () {
    $onTime = ticketAt('2026-12-08 10:00:00');
    $late = ticketAt('2026-12-08 11:00:00');
    $failedOnly = ticketAt('2026-12-08 12:00:00');

    AiUsageLog::factory()->create(['ticket_id' => $onTime->id, 'created_at' => '2026-12-08 10:00:12']);
    // A retry: only the first successful call counts.
    AiUsageLog::factory()->create(['ticket_id' => $onTime->id, 'created_at' => '2026-12-08 10:05:00']);
    AiUsageLog::factory()->failed()->create(['ticket_id' => $late->id, 'created_at' => '2026-12-08 11:00:05']);
    AiUsageLog::factory()->create(['ticket_id' => $late->id, 'created_at' => '2026-12-08 11:00:45']);
    AiUsageLog::factory()->failed()->create(['ticket_id' => $failedOnly->id, 'created_at' => '2026-12-08 12:00:03']);
    // Other operations don't count.
    AiUsageLog::factory()->create(['ticket_id' => $failedOnly->id, 'operation' => 'reply_agent', 'created_at' => '2026-12-08 12:00:04']);

    expect(dashboard($this->week)['triage']['timing'])->toBe([
        'triaged' => 2,
        'on_time' => 1,
        'target_seconds' => 30,
        'rate' => 50.0,
    ]);
});

test('tickets by status, by category and per day (FR-70)', function () {
    $billing = Category::factory()->create(['name' => 'Billing']);
    ticketAt('2026-12-04 00:00:00', ['status' => TicketStatus::Open, 'category_id' => $billing->id]);
    ticketAt('2026-12-04 23:59:59', ['status' => TicketStatus::Open, 'category_id' => $billing->id]);
    ticketAt('2026-12-09 08:00:00', ['status' => TicketStatus::Resolved, 'category_id' => null, 'resolved_at' => '2026-12-10 09:00:00']);
    ticketAt('2026-12-03 23:59:59', ['status' => TicketStatus::Closed]); // the day before the range

    $tickets = dashboard($this->week)['tickets'];

    expect($tickets['created'])->toBe(3)
        ->and($tickets['resolved'])->toBe(1)
        ->and(collect($tickets['by_status'])->pluck('count', 'value')->all())->toBe([
            'open' => 2, 'in_progress' => 0, 'waiting_on_customer' => 0, 'resolved' => 1, 'closed' => 0,
        ])
        ->and($tickets['by_category'])->toBe([
            ['name' => 'Billing', 'count' => 2],
            ['name' => 'Uncategorised', 'count' => 1],
        ])
        // Every day of the range, including the empty ones.
        ->and($tickets['per_day'])->toHaveCount(7)
        ->and($tickets['per_day'][0])->toBe(['date' => '2026-12-04', 'created' => 2, 'resolved' => 0])
        ->and($tickets['per_day'][5])->toBe(['date' => '2026-12-09', 'created' => 1, 'resolved' => 0])
        ->and($tickets['per_day'][6])->toBe(['date' => '2026-12-10', 'created' => 0, 'resolved' => 1]);
});

test('the date range reads presets, this month and custom ranges', function () {
    $today = CarbonImmutable::parse('2026-12-10 15:00:00');
    $range = fn (array $input) => DateRange::fromArray($input, $today)->toArray();

    expect($range([]))->toBe(['range' => '30d', 'from' => '2026-11-11', 'to' => '2026-12-10'])
        ->and($range(['range' => '7d']))->toBe(['range' => '7d', 'from' => '2026-12-04', 'to' => '2026-12-10'])
        ->and($range(['range' => '90d'])['from'])->toBe('2026-09-12')
        ->and($range(['range' => 'month']))->toBe(['range' => 'month', 'from' => '2026-12-01', 'to' => '2026-12-10'])
        ->and($range(['range' => 'custom', 'from' => '2026-10-01', 'to' => '2026-10-31']))
        ->toBe(['range' => 'custom', 'from' => '2026-10-01', 'to' => '2026-10-31']);

    // A bad custom range falls back to 30 days instead of failing.
    foreach ([
        ['from' => '2026-10-31', 'to' => '2026-10-01'], // reversed
        ['from' => '2026-12-01', 'to' => '2026-12-11'], // ends in the future
        ['from' => '2026-02-31', 'to' => '2026-03-05'], // no such day
        ['from' => '1 Oct', 'to' => '2026-10-05'],
        ['from' => ['x'], 'to' => '2026-10-05'],
    ] as $bad) {
        expect($range(['range' => 'custom', ...$bad])['range'])->toBe('30d');
    }

    expect($range(['range' => 'yearly'])['range'])->toBe('30d')
        // Longer than 366 days keeps the last 366.
        ->and($range(['range' => 'custom', 'from' => '2020-01-01', 'to' => '2026-12-10'])['from'])->toBe('2025-12-10');
});

test('admins see the dashboard for the chosen range', function () {
    ticketAt('2026-12-08 08:00:00');
    ticketAt('2026-11-01 08:00:00');

    $this->actingAs($this->admin)
        ->get(route('admin.analytics', ['range' => '7d']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Analytics/Index')
            ->where('filters', ['range' => '7d', 'from' => '2026-12-04', 'to' => '2026-12-10'])
            ->where('stats.tickets.created', 1)
            ->has('stats.tickets.per_day', 7)
            ->has('presets', 5));
});

test('the CSV export has the same numbers as the dashboard (FR-74)', function () {
    Category::factory()->create(['name' => '=HYPERLINK("http://x")']);
    ticketAt('2026-12-08 08:00:00', ['category_id' => Category::first()->id, 'first_response_at' => '2026-12-08 08:30:00']);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.analytics.export', ['range' => '7d']))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->assertDownload('supportiq-analytics-2026-12-04-to-2026-12-10.csv');

    $rows = array_map('str_getcsv', explode("\n", trim($response->streamedContent())));

    expect($rows[0])->toBe(['section', 'item', 'value'])
        ->and($rows)->toContain(['tickets', 'created', '1'])
        ->and($rows)->toContain(['first response', 'average minutes', '30'])
        ->and($rows)->toContain(['tickets created per day', '2026-12-08', '1'])
        // A name that would run as a spreadsheet formula is quoted.
        ->and($rows)->toContain(['tickets by category', '\'=HYPERLINK("http://x")', '1']);
});

test('only admins can open analytics or download the export (T-16)', function () {
    foreach ([User::factory()->customer()->create(), User::factory()->agent()->create()] as $user) {
        $this->actingAs($user)->get(route('admin.analytics'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.analytics.export'))->assertForbidden();
    }

    auth()->logout();
    $this->get(route('admin.analytics.export'))->assertRedirect(route('login'));
});
