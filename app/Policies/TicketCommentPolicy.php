<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;

/**
 * Usage: Gate::authorize('create', [TicketComment::class, $ticket, $isInternal]).
 */
class TicketCommentPolicy
{
    /**
     * Internal notes are never visible to customers (FR-23).
     */
    public function view(User $user, TicketComment $comment): bool
    {
        if ($comment->is_internal) {
            return $user->isStaff();
        }

        return $user->isStaff() || $comment->ticket->customer_id === $user->id;
    }

    /**
     * Public reply: ticket owner or staff, and not on a closed ticket
     * (reopen it first). Internal note: staff only.
     */
    public function create(User $user, Ticket $ticket, bool $internal = false): bool
    {
        if ($internal) {
            return $user->isStaff();
        }

        if ($ticket->status === TicketStatus::Closed) {
            return false;
        }

        return $user->isStaff() || $ticket->customer_id === $user->id;
    }
}
