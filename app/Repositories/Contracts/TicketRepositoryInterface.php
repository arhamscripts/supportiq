<?php

namespace App\Repositories\Contracts;

use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Support\TicketFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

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

    public function touch(Ticket $ticket): void;

    public function delete(Ticket $ticket): void;

    // ---------------------------------------------------------------- customer

    /**
     * @return LengthAwarePaginator<int, Ticket>
     */
    public function paginateForCustomer(User $customer, int $perPage = 25): LengthAwarePaginator;

    /**
     * Ticket count per status value, every status present (0 when none).
     *
     * @return array<string, int>
     */
    public function statusCountsForCustomer(User $customer): array;

    /**
     * @return Collection<int, Ticket>
     */
    public function recentForCustomer(User $customer, int $limit = 5): Collection;

    // ------------------------------------------------------------------- staff

    /**
     * The agent queue (FR-20), eager loaded for the list (NFR-06).
     *
     * @return LengthAwarePaginator<int, Ticket>
     */
    public function paginateForStaff(TicketFilters $filters, User $viewer, int $perPage = 25): LengthAwarePaginator;

    /**
     * @return array<string, int>
     */
    public function statusCountsForAssignee(User $assignee): array;

    public function countUnassignedActive(): int;

    /**
     * Unassigned active tickets, most urgent and oldest first.
     *
     * @return Collection<int, Ticket>
     */
    public function unassignedActive(int $limit = 10): Collection;

    /**
     * Active tickets assigned to a user, most recently updated first.
     *
     * @return Collection<int, Ticket>
     */
    public function activeAssignedTo(User $assignee, ?int $limit = null): Collection;

    // ------------------------------------------------------------ conversation

    /**
     * Loads everything the ticket page shows. Customers never get internal
     * notes or the customer's email address (T-02).
     */
    public function loadConversation(Ticket $ticket, bool $forStaff): Ticket;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addComment(Ticket $ticket, array $attributes): TicketComment;

    /**
     * For the AI's get_ticket_history tool (§6.3): the latest public replies
     * and status changes, oldest first. Internal notes are never included.
     *
     * @return Collection<int, TicketComment|ActivityLog>
     */
    public function historyFor(Ticket $ticket, int $limit = 20): Collection;

    /**
     * Whether anyone posted a public reply after the given moment.
     */
    public function hasPublicReplySince(Ticket $ticket, \DateTimeInterface $since): bool;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addAttachment(Ticket $ticket, array $attributes): Attachment;
}
