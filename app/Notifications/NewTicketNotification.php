<?php

namespace App\Notifications;

use App\Models\User;

/**
 * Sent to admins when a customer raises a ticket.
 */
class NewTicketNotification extends TicketNotification
{
    protected function message(User $notifiable): string
    {
        return "{$this->actorName('A customer')} opened {$this->ticket->reference}: {$this->ticket->subject}";
    }
}
