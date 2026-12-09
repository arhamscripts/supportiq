<?php

namespace App\Repositories\Eloquent;

use App\Enums\AiSuggestionStatus;
use App\Enums\AiSuggestionType;
use App\Enums\AiUsageStatus;
use App\Models\AiSuggestion;
use App\Models\AiUsageLog;
use App\Models\Ticket;
use App\Repositories\Contracts\AnalyticsRepositoryInterface;
use App\Support\DateRange;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;

/**
 * FR-73: aggregation runs in PostgreSQL through the Query Builder; PHP only
 * reshapes the grouped rows. The raw fragments are fixed SQL (aggregate
 * functions, FILTER, percentile_cont) with every value bound.
 */
class EloquentAnalyticsRepository implements AnalyticsRepositoryInterface
{
    public function ticketsByStatus(DateRange $range): array
    {
        return $this->tickets($range)
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    public function ticketsByCategory(DateRange $range): array
    {
        return $this->tickets($range)
            ->leftJoin('categories', 'categories.id', '=', 'tickets.category_id')
            ->select('categories.id', 'categories.name')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('aggregate')
            ->orderBy('categories.name')
            ->get()
            ->map(fn (object $row) => [
                'id' => $row->id === null ? null : (int) $row->id,
                'name' => $row->name,
                'count' => (int) $row->aggregate,
            ])
            ->values()
            ->all();
    }

    public function ticketsPerDay(DateRange $range): array
    {
        $perDay = fn (string $column) => Ticket::query()->toBase()
            ->whereNull('tickets.deleted_at')
            ->whereBetween($column, [$range->from, $range->to])
            ->selectRaw("date({$column}) as day, count(*) as aggregate")
            ->groupByRaw("date({$column})")
            ->pluck('aggregate', 'day')
            ->mapWithKeys(fn ($count, $day) => [(string) $day => (int) $count])
            ->all();

        return [
            'created' => $perDay('created_at'),
            'resolved' => $perDay('resolved_at'),
        ];
    }

    public function firstResponse(DateRange $range): array
    {
        $seconds = 'extract(epoch from (first_response_at - created_at))';

        $row = $this->tickets($range)
            ->selectRaw('count(first_response_at) as answered')
            ->selectRaw('count(*) - count(first_response_at) as unanswered')
            ->selectRaw("avg({$seconds}) as average_seconds")
            ->selectRaw("percentile_cont(0.5) within group (order by {$seconds}) as median_seconds")
            ->first();

        return [
            'answered' => (int) $row->answered,
            'unanswered' => (int) $row->unanswered,
            'average_seconds' => $row->average_seconds === null ? null : (float) $row->average_seconds,
            'median_seconds' => $row->median_seconds === null ? null : (float) $row->median_seconds,
        ];
    }

    public function suggestionOutcomes(AiSuggestionType $type, DateRange $range): array
    {
        $rows = $this->suggestions($type, $range)
            ->select('status')
            ->selectRaw('(payload is null) as running')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->groupByRaw('(payload is null)')
            ->get();

        $outcomes = ['accepted' => 0, 'edited' => 0, 'rejected' => 0, 'waiting' => 0, 'running' => 0, 'failed' => 0];

        foreach ($rows as $row) {
            $key = $row->status === AiSuggestionStatus::Pending->value
                ? ($row->running ? 'running' : 'waiting')
                : $row->status;

            if (array_key_exists($key, $outcomes)) {
                $outcomes[$key] += (int) $row->aggregate;
            }
        }

        return $outcomes;
    }

    public function triageCategoryKept(DateRange $range): array
    {
        $row = $this->suggestions(AiSuggestionType::Triage, $range)
            ->whereIn('ai_suggestions.status', [
                AiSuggestionStatus::Accepted->value,
                AiSuggestionStatus::Edited->value,
                AiSuggestionStatus::Rejected->value,
            ])
            // An edited triage records what was applied next to the AI's answer.
            ->leftJoin('categories as applied', function (JoinClause $join) {
                $join->whereRaw("applied.id = cast(ai_suggestions.payload->'applied'->>'category_id' as bigint)");
            })
            ->selectRaw('count(*) as reviewed')
            ->selectRaw(
                "count(*) filter (where ai_suggestions.status = ? or (ai_suggestions.status = ? and applied.slug = ai_suggestions.payload->>'category')) as kept",
                [AiSuggestionStatus::Accepted->value, AiSuggestionStatus::Edited->value],
            )
            ->first();

        return ['reviewed' => (int) $row->reviewed, 'kept' => (int) $row->kept];
    }

    public function triageTiming(DateRange $range, int $withinSeconds): array
    {
        $firstSuccess = AiUsageLog::query()->toBase()
            ->where('operation', 'triage')
            ->where('status', AiUsageStatus::Success->value)
            ->whereNotNull('ticket_id')
            ->select('ticket_id')
            ->selectRaw('min(created_at) as finished_at')
            ->groupBy('ticket_id');

        $row = $this->tickets($range)
            ->joinSub($firstSuccess, 'triage', 'triage.ticket_id', '=', 'tickets.id')
            ->selectRaw('count(*) as triaged')
            ->selectRaw(
                'count(*) filter (where triage.finished_at <= tickets.created_at + make_interval(secs => ?)) as on_time',
                [$withinSeconds],
            )
            ->first();

        return ['triaged' => (int) $row->triaged, 'on_time' => (int) $row->on_time];
    }

    /**
     * Tickets created in the range, without the soft-deleted ones.
     */
    private function tickets(DateRange $range): Builder
    {
        return Ticket::query()->toBase()
            ->whereNull('tickets.deleted_at')
            ->whereBetween('tickets.created_at', [$range->from, $range->to]);
    }

    private function suggestions(AiSuggestionType $type, DateRange $range): Builder
    {
        return AiSuggestion::query()->toBase()
            ->where('ai_suggestions.type', $type->value)
            ->whereBetween('ai_suggestions.created_at', [$range->from, $range->to]);
    }
}
