<?php

namespace App\Repositories\Contracts;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The only place that builds ticket queries (PRD §8.2, NFR-13).
 * Agent-desk filtering is added in Phase 3.
 */
interface TicketRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Ticket;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Ticket $ticket, array $attributes): Ticket;

    /**
     * A customer's own tickets, newest first, with category and assignee eager-loaded.
     *
     * @return LengthAwarePaginator<int, Ticket>
     */
    public function paginateForCustomer(User $customer, int $perPage = 25): LengthAwarePaginator;
}
