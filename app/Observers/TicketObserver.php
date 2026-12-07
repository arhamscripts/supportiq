<?php

namespace App\Observers;

use App\Models\Ticket;
use App\Services\ActivityLogger;

/**
 * FR-62: every change to status, priority, category or assignee is logged
 * with its actor, whichever code path made it (agent, customer, AI job).
 */
class TicketObserver
{
    public function __construct(private ActivityLogger $logger) {}

    public function created(Ticket $ticket): void
    {
        // Dated with the ticket, so backdated demo tickets line up.
        $this->logger->record($ticket, 'created', null, [
            'status' => $ticket->status->value,
            'priority' => $ticket->priority->value,
        ], $ticket->customer, $ticket->created_at);
    }

    public function updated(Ticket $ticket): void
    {
        $this->logger->recordChanges($ticket);
    }

    public function deleted(Ticket $ticket): void
    {
        // A force delete removes the ticket and, by cascade, its timeline.
        if (! $ticket->isForceDeleting()) {
            $this->logger->record($ticket, 'deleted');
        }
    }

    public function restored(Ticket $ticket): void
    {
        $this->logger->record($ticket, 'restored');
    }
}
