<?php

namespace App\Repositories\Eloquent;

use App\Models\ActivityLog;
use App\Models\Ticket;
use App\Repositories\Contracts\ActivityLogRepositoryInterface;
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
}
