<?php

namespace App\Notifications;

use App\Models\User;

/**
 * Sent to the agent a ticket was assigned to.
 */
class TicketAssignedNotification extends TicketNotification
{
    protected function message(User $notifiable): string
    {
        return $this->actor
            ? "{$this->actor->name} assigned {$this->ticket->reference} to you"
            : "{$this->ticket->reference} was assigned to you";
    }
}
