<?php

namespace App\Notifications;

use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Sent when someone replies or adds an internal note. Internal notes are
 * only ever sent to staff (SendTicketNotifications decides recipients).
 */
class TicketReplyNotification extends TicketNotification
{
    public function __construct(public TicketComment $comment)
    {
        parent::__construct($comment->ticket, $comment->author);
    }

    protected function message(User $notifiable): string
    {
        $who = $this->actorName();
        $reference = $this->ticket->reference;

        return match (true) {
            $this->comment->is_internal => "{$who} added an internal note on {$reference}",
            ! $notifiable->isStaff() => "Support replied to your ticket {$reference}",
            default => "{$who} replied on {$reference}",
        };
    }

    protected function detail(User $notifiable): ?string
    {
        return Str::limit($this->comment->body, 500);
    }
}
