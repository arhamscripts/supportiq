<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Events\TicketAssigned;
use App\Events\TicketCreated;
use App\Events\TicketStatusChanged;
use App\Models\ActivityLog;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\Contracts\ActivityLogRepositoryInterface;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\TicketRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Support\TicketFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Ticket business rules (PRD §8.2). Controllers call this; it calls the repositories.
 * Field changes are written to the activity log by TicketObserver (FR-62).
 */
class TicketService
{
    public function __construct(
        private TicketRepositoryInterface $tickets,
        private CategoryRepositoryInterface $categories,
        private UserRepositoryInterface $users,
        private ActivityLogRepositoryInterface $activity,
        private AttachmentService $attachments,
    ) {}

    /**
     * Categories for the ticket form's select.
     *
     * @return Collection<int, array{id: int, name: string, description: string|null}>
     */
    public function categoryOptions(): Collection
    {
        return $this->categories->all()
            ->map(fn ($category) => $category->only(['id', 'name', 'description']))
            ->values();
    }

    /**
     * Select options for the agent queue and workspace.
     *
     * @return array{statuses: list<array{value: string, label: string}>, priorities: list<array{value: string, label: string}>, categories: Collection<int, array{id: int, name: string}>, agents: Collection<int, array{id: int, name: string}>}
     */
    public function staffOptions(): array
    {
        return [
            'statuses' => TicketStatus::options(),
            'priorities' => TicketPriority::options(),
            'categories' => $this->categories->all()->map(fn ($c) => $c->only(['id', 'name']))->values(),
            'agents' => $this->users->assignableStaff()->map(fn ($u) => $u->only(['id', 'name']))->values(),
        ];
    }

    /**
     * FR-10: create a ticket with its attachments, then fire TicketCreated
     * (after commit) so AI triage can start without blocking the request.
     *
     * @param  array{subject: string, description: string, category_id: int}  $data
     * @param  list<UploadedFile>  $files
     */
    public function create(User $customer, array $data, array $files = []): Ticket
    {
        $storedPaths = [];

        try {
            $ticket = DB::transaction(function () use ($customer, $data, $files, &$storedPaths) {
                $ticket = $this->tickets->create([
                    'customer_id' => $customer->id,
                    'category_id' => $data['category_id'],
                    'subject' => $data['subject'],
                    'description' => $data['description'],
                ]);

                foreach ($files as $file) {
                    $storedPaths[] = $this->attachments->store($ticket, $file, $customer)->path;
                }

                TicketCreated::dispatch($ticket);

                return $ticket;
            });
        } catch (Throwable $e) {
            // The rows were rolled back; do not leave orphaned files behind.
            $this->attachments->deleteFiles($storedPaths);

            throw $e;
        }

        return $ticket;
    }

    // ---------------------------------------------------------------- customer

    /**
     * @return LengthAwarePaginator<int, Ticket>
     */
    public function paginateForCustomer(User $customer): LengthAwarePaginator
    {
        return $this->tickets->paginateForCustomer($customer, config('supportiq.tickets.per_page'));
    }

    /**
     * @return array{counts: array<string, int>, recent: Collection<int, Ticket>}
     */
    public function customerDashboard(User $customer): array
    {
        return [
            'counts' => $this->tickets->statusCountsForCustomer($customer),
            'recent' => $this->tickets->recentForCustomer($customer),
        ];
    }

    // ------------------------------------------------------------------- staff

    /**
     * @return LengthAwarePaginator<int, Ticket>
     */
    public function staffQueue(TicketFilters $filters, User $viewer): LengthAwarePaginator
    {
        return $this->tickets->paginateForStaff($filters, $viewer, config('supportiq.tickets.per_page'));
    }

    /**
     * Agent dashboard (PRD §10 page 8): my queue counts and the unassigned list.
     *
     * @return array{counts: array<string, int>, unassigned_count: int, unassigned: Collection<int, Ticket>, mine: Collection<int, Ticket>}
     */
    public function agentDashboard(User $agent): array
    {
        return [
            'counts' => $this->tickets->statusCountsForAssignee($agent),
            'unassigned_count' => $this->tickets->countUnassignedActive(),
            'unassigned' => $this->tickets->unassignedActive(10),
            'mine' => $this->tickets->activeAssignedTo($agent, 10),
        ];
    }

    /**
     * @return Collection<int, ActivityLog>
     */
    public function activityFor(Ticket $ticket): Collection
    {
        return $this->activity->forTicket($ticket);
    }

    /**
     * FR-21, FR-22: change status, priority, category or assignee.
     * Only the keys present in $data are applied.
     *
     * @param  array{status?: TicketStatus|string, priority?: TicketPriority|string, category_id?: int|null, assigned_to?: int|null}  $data
     * @return bool Whether anything changed.
     */
    public function updateAsStaff(Ticket $ticket, User $actor, array $data): bool
    {
        $attributes = [];

        if (array_key_exists('status', $data)) {
            $status = $data['status'] instanceof TicketStatus ? $data['status'] : TicketStatus::from($data['status']);

            if ($status !== $ticket->status) {
                $attributes += $this->statusAttributes($ticket, $status);
            }
        }

        if (array_key_exists('priority', $data)) {
            $priority = $data['priority'] instanceof TicketPriority ? $data['priority'] : TicketPriority::from($data['priority']);

            if ($priority !== $ticket->priority) {
                $attributes['priority'] = $priority;
            }
        }

        foreach (['category_id', 'assigned_to'] as $column) {
            if (array_key_exists($column, $data) && $data[$column] !== $ticket->getAttribute($column)) {
                $attributes[$column] = $data[$column];
            }
        }

        if ($attributes === []) {
            return false;
        }

        $this->apply($ticket, $attributes, $actor);

        return true;
    }

    /**
     * The summary an agent accepted from AI triage (FR-31).
     */
    public function setAiSummary(Ticket $ticket, ?string $summary): void
    {
        $this->tickets->update($ticket, ['ai_summary' => $summary]);
    }

    /**
     * Unassign every active ticket of a user, e.g. when they are deactivated,
     * so the tickets go back to the queue.
     *
     * @return int How many tickets were unassigned.
     */
    public function releaseAssignedTickets(User $assignee): int
    {
        $tickets = $this->tickets->activeAssignedTo($assignee);

        DB::transaction(function () use ($tickets) {
            foreach ($tickets as $ticket) {
                $this->tickets->update($ticket, ['assigned_to' => null]);
            }
        });

        return $tickets->count();
    }

    /**
     * Soft delete (admin only, PRD §11).
     */
    public function delete(Ticket $ticket): void
    {
        $this->tickets->delete($ticket);
    }

    // ----------------------------------------------------------- conversation

    /**
     * The ticket with its conversation; internal notes only for viewers allowed to see them.
     */
    public function conversationFor(Ticket $ticket, User $viewer): Ticket
    {
        return $this->tickets->loadConversation($ticket, $viewer->can('viewInternalNotes', $ticket));
    }

    /**
     * FR-14: close a ticket. Closing also counts as resolved if it was not already.
     */
    public function close(Ticket $ticket, ?User $actor = null): Ticket
    {
        return $this->apply($ticket, $this->statusAttributes($ticket, TicketStatus::Closed), $actor);
    }

    /**
     * FR-14: reopen a resolved or closed ticket.
     */
    public function reopen(Ticket $ticket, ?User $actor = null): Ticket
    {
        return $this->apply($ticket, $this->statusAttributes($ticket, TicketStatus::Open), $actor);
    }

    // --------------------------------------------------------------- internal

    /**
     * Status plus the timestamps that go with it.
     *
     * @return array<string, mixed>
     */
    private function statusAttributes(Ticket $ticket, TicketStatus $status): array
    {
        return match ($status) {
            TicketStatus::Closed => [
                'status' => $status,
                'resolved_at' => $ticket->resolved_at ?? now(),
                'closed_at' => now(),
            ],
            TicketStatus::Resolved => [
                'status' => $status,
                'resolved_at' => $ticket->resolved_at ?? now(),
                'closed_at' => null,
            ],
            default => [
                'status' => $status,
                'resolved_at' => null,
                'closed_at' => null,
            ],
        };
    }

    /**
     * Save the changes and announce status and assignee changes (after commit).
     *
     * @param  array<string, mixed>  $attributes
     */
    private function apply(Ticket $ticket, array $attributes, ?User $actor): Ticket
    {
        $fromStatus = $ticket->status;
        $fromAssignee = $ticket->assigned_to;

        return DB::transaction(function () use ($ticket, $attributes, $actor, $fromStatus, $fromAssignee) {
            $this->tickets->update($ticket, $attributes);

            if ($ticket->status !== $fromStatus) {
                TicketStatusChanged::dispatch($ticket, $fromStatus, $actor);
            }

            if ($ticket->assigned_to !== null && $ticket->assigned_to !== $fromAssignee) {
                $assignee = $ticket->unsetRelation('assignee')->assignee;
                TicketAssigned::dispatch($ticket, $assignee, $actor);
            }

            return $ticket;
        });
    }
}
