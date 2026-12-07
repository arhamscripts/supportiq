<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Events\TicketCreated;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\TicketRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Ticket business rules (PRD §8.2). Controllers call this; it calls the repository.
 */
class TicketService
{
    public function __construct(
        private TicketRepositoryInterface $tickets,
        private CategoryRepositoryInterface $categories,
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
    public function close(Ticket $ticket): Ticket
    {
        return $this->tickets->update($ticket, [
            'status' => TicketStatus::Closed,
            'resolved_at' => $ticket->resolved_at ?? now(),
            'closed_at' => now(),
        ]);
    }

    /**
     * FR-14: reopen a resolved or closed ticket.
     */
    public function reopen(Ticket $ticket): Ticket
    {
        return $this->tickets->update($ticket, [
            'status' => TicketStatus::Open,
            'resolved_at' => null,
            'closed_at' => null,
        ]);
    }
}
