<?php

namespace App\Repositories\Contracts;

use App\Models\ActivityLog;
use App\Models\Ticket;
use App\Support\ActivityLogFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ActivityLogRepositoryInterface
{
    /**
     * @param  array{ticket_id: int, user_id: int|null, action: string, old_values: array<string, mixed>|null, new_values: array<string, mixed>|null, created_at?: \DateTimeInterface}  $attributes
     */
    public function create(array $attributes): ActivityLog;

    /**
     * A ticket's timeline, newest first, with each actor.
     *
     * @return Collection<int, ActivityLog>
     */
    public function forTicket(Ticket $ticket): Collection;

    /**
     * Every ticket's changes, newest first, with the actor and the ticket
     * (deleted tickets included).
     *
     * @return LengthAwarePaginator<int, ActivityLog>
     */
    public function paginate(ActivityLogFilters $filters, int $perPage = 25): LengthAwarePaginator;
}
