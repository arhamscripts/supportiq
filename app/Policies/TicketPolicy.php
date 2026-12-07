<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

/**
 * PRD §11. Customers act only on their own tickets; agents and admins on all.
 * Comment rules (public reply, internal note) are in TicketCommentPolicy.
 */
class TicketPolicy
{
    /**
     * Everyone has a ticket list; what it contains is scoped by role in the repository.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isStaff() || $this->owns($user, $ticket);
    }

    /**
     * Customers raise their own; agents and admins may raise one on a customer's behalf.
     */
    public function create(User $user): bool
    {
        return true;
    }

    public function close(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket) && $ticket->status !== TicketStatus::Closed;
    }

    public function reopen(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket) && ! $ticket->status->isActive();
    }

    /**
     * Change status, priority or category (FR-22).
     */
    public function update(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    public function viewInternalNotes(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    /**
     * Ticket-level activity timeline. The global activity log is admin-only (Gate).
     */
    public function viewActivity(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    /**
     * Soft delete.
     */
    public function delete(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, Ticket $ticket): bool
    {
        return false;
    }

    private function owns(User $user, Ticket $ticket): bool
    {
        return $ticket->customer_id === $user->id;
    }
}
