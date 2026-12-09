<?php

namespace App\Services;

use App\Enums\AiSuggestionType;
use App\Enums\TicketStatus;
use App\Repositories\Contracts\AnalyticsRepositoryInterface;
use App\Support\DateRange;

/**
 * The admin analytics dashboard (FR-70–74): shapes the repository's
 * aggregates into what the page and the CSV export show.
 */
class AnalyticsService
{
    public function __construct(private AnalyticsRepositoryInterface $analytics) {}

    /**
     * @return array<string, mixed>
     */
    public function dashboard(DateRange $range): array
    {
        $byStatus = $this->analytics->ticketsByStatus($range);
        $perDay = $this->analytics->ticketsPerDay($range);
        $target = (int) config('supportiq.analytics.triage_target_seconds');
        $kept = $this->analytics->triageCategoryKept($range);
        $timing = $this->analytics->triageTiming($range, $target);

        return [
            'tickets' => [
                'created' => array_sum($byStatus),
                'resolved' => array_sum($perDay['resolved']),
                // Every status, in workflow order, so the chart never reshuffles.
                'by_status' => array_map(fn (TicketStatus $status) => [
                    'value' => $status->value,
                    'label' => $status->label(),
                    'count' => $byStatus[$status->value] ?? 0,
                ], TicketStatus::cases()),
                'by_category' => array_map(fn (array $row) => [
                    'name' => $row['name'] ?? 'Uncategorised',
                    'count' => $row['count'],
                ], $this->analytics->ticketsByCategory($range)),
                'per_day' => array_map(fn (string $day) => [
                    'date' => $day,
                    'created' => $perDay['created'][$day] ?? 0,
                    'resolved' => $perDay['resolved'][$day] ?? 0,
                ], $range->days()),
            ],
            'first_response' => $this->analytics->firstResponse($range),
            'drafts' => $this->acceptance($this->analytics->suggestionOutcomes(AiSuggestionType::Reply, $range)),
            'triage' => [
                ...$this->acceptance($this->analytics->suggestionOutcomes(AiSuggestionType::Triage, $range)),
                'category_kept' => [...$kept, 'rate' => $this->rate($kept['kept'], $kept['reviewed'])],
                'timing' => [...$timing, 'target_seconds' => $target, 'rate' => $this->rate($timing['on_time'], $timing['triaged'])],
            ],
        ];
    }

    /**
     * FR-74: the dashboard as CSV rows (section, item, value), header first.
     *
     * @return list<list<string|int|float>>
     */
    public function csvRows(DateRange $range): array
    {
        $data = $this->dashboard($range);
        $rows = [
            ['section', 'item', 'value'],
            ['range', 'from', $range->from->toDateString()],
            ['range', 'to', $range->to->toDateString()],
            ['tickets', 'created', $data['tickets']['created']],
            ['tickets', 'resolved', $data['tickets']['resolved']],
        ];

        foreach ($data['tickets']['by_status'] as $status) {
            $rows[] = ['tickets by status', $status['label'], $status['count']];
        }
        foreach ($data['tickets']['by_category'] as $category) {
            $rows[] = ['tickets by category', $category['name'], $category['count']];
        }
        foreach ($data['tickets']['per_day'] as $day) {
            $rows[] = ['tickets created per day', $day['date'], $day['created']];
            $rows[] = ['tickets resolved per day', $day['date'], $day['resolved']];
        }

        $response = $data['first_response'];
        $rows[] = ['first response', 'answered tickets', $response['answered']];
        $rows[] = ['first response', 'unanswered tickets', $response['unanswered']];
        $rows[] = ['first response', 'average minutes', $this->minutes($response['average_seconds'])];
        $rows[] = ['first response', 'median minutes', $this->minutes($response['median_seconds'])];

        foreach (['drafts' => 'AI reply drafts', 'triage' => 'AI triage'] as $key => $section) {
            foreach ($data[$key]['outcomes'] as $outcome => $count) {
                $rows[] = [$section, $outcome, $count];
            }
            $rows[] = [$section, 'acceptance rate %', $data[$key]['rate'] ?? ''];
        }
        $rows[] = ['AI triage', 'category kept rate %', $data['triage']['category_kept']['rate'] ?? ''];
        $rows[] = ['AI triage', "ready within {$data['triage']['timing']['target_seconds']} s rate %", $data['triage']['timing']['rate'] ?? ''];

        return array_map(fn (array $row) => array_map($this->csvSafe(...), $row), $rows);
    }

    /**
     * FR-72: approved ÷ generated. A generated suggestion produced a result
     * (approved, edited, discarded or still waiting for review); failed and
     * running ones produced nothing to approve.
     *
     * @param  array{accepted: int, edited: int, rejected: int, waiting: int, running: int, failed: int}  $outcomes
     * @return array{outcomes: array<string, int>, generated: int, approved: int, rate: float|null}
     */
    private function acceptance(array $outcomes): array
    {
        $approved = $outcomes['accepted'] + $outcomes['edited'];
        $generated = $approved + $outcomes['rejected'] + $outcomes['waiting'];

        return [
            'outcomes' => $outcomes,
            'generated' => $generated,
            'approved' => $approved,
            'rate' => $this->rate($approved, $generated),
        ];
    }

    /** A percentage to one decimal, or null when there is nothing to divide. */
    private function rate(int $part, int $whole): ?float
    {
        return $whole === 0 ? null : round($part / $whole * 100, 1);
    }

    private function minutes(?float $seconds): string|float
    {
        return $seconds === null ? '' : round($seconds / 60, 1);
    }

    /**
     * Category names are typed by admins; a cell starting with = + - @ would
     * run as a formula in Excel, so it is quoted (OWASP CSV injection).
     */
    private function csvSafe(string|int|float $value): string|int|float
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
