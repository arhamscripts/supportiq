<?php

namespace App\Listeners;

use App\Events\CommentPosted;
use App\Events\TicketAssigned;
use App\Events\TicketCreated;
use App\Events\TicketStatusChanged;
use App\Models\User;
use App\Notifications\NewTicketNotification;
use App\Notifications\TicketAssignedNotification;
use App\Notifications\TicketNotification;
use App\Notifications\TicketReplyNotification;
use App\Notifications\TicketStatusChangedNotification;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Notification;

/**
 * Who hears about what (FR-60, PRD §11 "Receive notifications"):
 *
 * - New ticket      → admins.
 * - Assignment      → the new assignee.
 * - Public reply    → the customer if staff replied; the assignee if the customer did.
 * - Internal note   → the assignee (never the customer).
 * - Status change   → the customer and the assignee.
 *
 * Nobody is told about their own action, and deactivated users get nothing.
 */
class SendTicketNotifications
{
    public function __construct(private UserRepositoryInterface $users) {}

    public function handleTicketCreated(TicketCreated $event): void
    {
        $customer = $event->ticket->customer;

        $this->send($this->users->activeAdmins(), new NewTicketNotification($event->ticket, $customer), $customer);
    }

    public function handleTicketAssigned(TicketAssigned $event): void
    {
        $this->send([$event->assignee], new TicketAssignedNotification($event->ticket, $event->actor), $event->actor);
    }

    public function handleCommentPosted(CommentPosted $event): void
    {
        $comment = $event->comment;
        $ticket = $comment->ticket;
        $author = $comment->author;

        $recipients = match (true) {
            $comment->is_internal => [$ticket->assignee],
            (bool) $author?->isStaff() => [$ticket->customer],
            default => [$ticket->assignee],
        };

        $this->send($recipients, new TicketReplyNotification($comment), $author);
    }

    public function handleTicketStatusChanged(TicketStatusChanged $event): void
    {
        $ticket = $event->ticket;

        $this->send(
            [$ticket->customer, $ticket->assignee],
            new TicketStatusChangedNotification($ticket, $event->actor, $event->from),
            $event->actor,
        );
    }

    /**
     * @param  iterable<User|null>  $recipients
     */
    private function send(iterable $recipients, TicketNotification $notification, ?User $actor): void
    {
        $users = collect($recipients)
            ->filter(fn (?User $user) => $user !== null && $user->is_active && ! $user->is($actor))
            ->unique('id')
            ->values();

        if ($users->isNotEmpty()) {
            Notification::send($users, $notification);
        }
    }
}
