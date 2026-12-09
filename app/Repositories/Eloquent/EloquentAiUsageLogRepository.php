<?php

namespace App\Repositories\Eloquent;

use App\Enums\AiUsageStatus;
use App\Models\AiUsageLog;
use App\Repositories\Contracts\AiUsageLogRepositoryInterface;
use App\Support\AiUsageLogFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentAiUsageLogRepository implements AiUsageLogRepositoryInterface
{
    public function create(array $attributes): AiUsageLog
    {
        return AiUsageLog::create($attributes);
    }

    public function paginate(AiUsageLogFilters $filters, int $perPage = 25): LengthAwarePaginator
    {
        return $this->filtered($filters)
            ->select([
                'id', 'user_id', 'ticket_id', 'ai_suggestion_id', 'operation', 'model',
                'total_tokens', 'latency_ms', 'status', 'error_message', 'created_at',
            ])
            ->with(['user:id,name', 'ticket' => fn ($query) => $query->withTrashed()->select('id', 'reference', 'subject', 'deleted_at')])
            ->latest()
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function summary(AiUsageLogFilters $filters): array
    {
        $row = $this->filtered($filters)->toBase()
            ->selectRaw('count(*) as calls')
            ->selectRaw('count(*) filter (where status = ?) as errors', [AiUsageStatus::Error->value])
            ->selectRaw('coalesce(sum(total_tokens), 0) as tokens')
            ->selectRaw('avg(latency_ms) as average_latency_ms')
            ->first();

        return [
            'calls' => (int) $row->calls,
            'errors' => (int) $row->errors,
            'tokens' => (int) $row->tokens,
            'average_latency_ms' => $row->average_latency_ms === null ? null : (int) round((float) $row->average_latency_ms),
        ];
    }

    public function find(int $id): ?AiUsageLog
    {
        return AiUsageLog::query()
            ->with(['user:id,name', 'ticket' => fn ($query) => $query->withTrashed()->select('id', 'reference', 'subject', 'deleted_at')])
            ->find($id);
    }

    /**
     * @return Builder<AiUsageLog>
     */
    private function filtered(AiUsageLogFilters $filters): Builder
    {
        return AiUsageLog::query()
            ->whereBetween('created_at', [$filters->range->from, $filters->range->to])
            ->when($filters->operation, fn (Builder $query, string $operation) => $query->where('operation', $operation))
            ->when($filters->status, fn (Builder $query, AiUsageStatus $status) => $query->where('status', $status->value));
    }
}
