<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\Contracts\ActivityLogRepositoryInterface;
use Illuminate\Support\Facades\Auth;

/**
 * Writes the ticket audit trail (FR-62, NFR-15). Called by TicketObserver
 * for field changes, and by services for actions such as AI accept/reject.
 *
 * Values are stored with a name snapshot (e.g. the assignee's name at the
 * time), so the timeline still reads correctly after a rename or deletion.
 */
class ActivityLogger
{
    /**
     * Ticket columns that are audited, and the action each change records.
     */
    public const TRACKED = [
        'status' => 'status_changed',
        'priority' => 'priority_changed',
        'category_id' => 'category_changed',
        'assigned_to' => 'assigned',
    ];

    public function __construct(private ActivityLogRepositoryInterface $logs) {}

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function record(Ticket $ticket, string $action, ?array $old = null, ?array $new = null, ?User $actor = null, ?\DateTimeInterface $at = null): ActivityLog
    {
        $attributes = [
            'ticket_id' => $ticket->id,
            // Null when no one is signed in: queued jobs, seeders, the AI.
            'user_id' => ($actor ?? Auth::user())?->id,
            'action' => $action,
            'old_values' => $old,
            'new_values' => $new,
        ];

        if ($at !== null) {
            $attributes['created_at'] = $at;
        }

        return $this->logs->create($attributes);
    }

    /**
     * One entry per tracked column that changed in the last save.
     */
    public function recordChanges(Ticket $ticket): void
    {
        foreach (self::TRACKED as $column => $action) {
            if (! $ticket->wasChanged($column)) {
                continue;
            }

            $this->record(
                $ticket,
                $action,
                $this->snapshot($column, $ticket->getOriginal($column)),
                $this->snapshot($column, $ticket->getAttribute($column)),
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(string $column, mixed $value): array
    {
        $value = $value instanceof \BackedEnum ? $value->value : $value;

        return match ($column) {
            'assigned_to' => ['assigned_to' => $value, 'name' => $value ? User::query()->whereKey($value)->value('name') : null],
            'category_id' => ['category_id' => $value, 'name' => $value ? Category::query()->whereKey($value)->value('name') : null],
            default => [$column => $value],
        };
    }
}
