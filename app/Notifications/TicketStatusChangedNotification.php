<?php

namespace App\Notifications;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

/**
 * Sent to the customer and the assignee when the status changes (T-12).
 */
class TicketStatusChangedNotification extends TicketNotification
{
    /**
     * Captured now: the queued job reloads the ticket, which may have moved on.
     */
    public TicketStatus $to;

    public function __construct(Ticket $ticket, ?User $actor, public TicketStatus $from)
    {
        parent::__construct($ticket, $actor);

        $this->to = $ticket->status;
    }

    protected function message(User $notifiable): string
    {
        // Customers see the same wording as their status badge.
        $label = ! $notifiable->isStaff() && $this->to === TicketStatus::WaitingOnCustomer
            ? 'waiting on your reply'
            : mb_strtolower($this->to->label());

        return "{$this->ticket->reference} is now {$label}";
    }

    protected function detail(User $notifiable): ?string
    {
        return $this->actor ? "Changed by {$this->actor->name}." : null;
    }
}
