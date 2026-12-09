<?php

namespace App\Repositories\Eloquent;

use App\Models\ActivityLog;
use App\Models\Ticket;
use App\Repositories\Contracts\ActivityLogRepositoryInterface;
use App\Support\ActivityLogFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentActivityLogRepository implements ActivityLogRepositoryInterface
{
    public function create(array $attributes): ActivityLog
    {
        // created_at is not fillable; it is set explicitly for backdated entries.
        return tap(new ActivityLog, function (ActivityLog $log) use ($attributes) {
            $log->forceFill($attributes)->save();
        });
    }

    public function forTicket(Ticket $ticket): Collection
    {
        return $ticket->activities()
            ->with('user:id,name')
            ->latest()
            ->latest('id')
            ->get();
    }

    public function paginate(ActivityLogFilters $filters, int $perPage = 25): LengthAwarePaginator
    {
        return ActivityLog::query()
            ->whereBetween('created_at', [$filters->range->from, $filters->range->to])
            ->when($filters->actions(), fn (Builder $query, array $actions) => $query->whereIn('action', $actions))
            ->when($filters->actor, fn (Builder $query, string $actor) => $actor === 'system'
                ? $query->whereNull('user_id')
                : $query->where('user_id', (int) $actor))
            ->when($filters->ticket, fn (Builder $query, string $ticket) => $query->whereHas(
                'ticket',
                // "61" finds SIQ-000061; a full or partial reference works too.
                fn (Builder $tickets) => ctype_digit($ticket)
                    ? $tickets->withTrashed()->whereKey((int) $ticket)
                    : $tickets->withTrashed()->whereLike('reference', "%{$ticket}%"),
            ))
            ->with([
                'user:id,name',
                'ticket' => fn ($query) => $query->withTrashed()->select('id', 'reference', 'subject', 'deleted_at'),
            ])
            ->latest()
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
