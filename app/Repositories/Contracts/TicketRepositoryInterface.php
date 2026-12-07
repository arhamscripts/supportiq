<?php

namespace App\Repositories\Contracts;

use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The only place that builds ticket queries (PRD §8.2, NFR-13). The ticket
 * is the aggregate root, so its comments and attachments are written here too.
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
     * Bump updated_at, e.g. after a reply that changes nothing else.
     */
    public function touch(Ticket $ticket): void;

    /**
     * A customer's own tickets, newest first, with category and assignee eager-loaded.
     *
     * @return LengthAwarePaginator<int, Ticket>
     */
    public function paginateForCustomer(User $customer, int $perPage = 25): LengthAwarePaginator;

    /**
     * Number of the customer's tickets per status, every status present (0 if none).
     *
     * @return array<string, int> keyed by TicketStatus value
     */
    public function statusCountsForCustomer(User $customer): array;

    /**
     * The customer's most recently updated tickets.
     *
     * @return Collection<int, Ticket>
     */
    public function recentForCustomer(User $customer, int $limit = 5): Collection;

    /**
     * Eager-load everything the ticket page shows. Internal notes are only
     * loaded when $includeInternal is true (FR-23).
     */
    public function loadConversation(Ticket $ticket, bool $includeInternal): Ticket;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addComment(Ticket $ticket, array $attributes): TicketComment;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addAttachment(Ticket $ticket, array $attributes): Attachment;
}
