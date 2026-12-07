<?php

namespace App\Policies;

use App\Enums\AiSuggestionStatus;
use App\Models\AiSuggestion;
use App\Models\Ticket;
use App\Models\User;

/**
 * AI output is staff-only and needs a human decision before it takes effect
 * (FR-31, FR-43, FR-44).
 */
class AiSuggestionPolicy
{
    public function view(User $user, AiSuggestion $suggestion): bool
    {
        return $user->isStaff();
    }

    /**
     * Request an AI reply draft for a ticket (FR-40).
     * Usage: Gate::authorize('create', [AiSuggestion::class, $ticket]).
     */
    public function create(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    /**
     * Accept, edit, approve-and-send or reject. Only pending suggestions.
     */
    public function review(User $user, AiSuggestion $suggestion): bool
    {
        return $user->isStaff() && $suggestion->status === AiSuggestionStatus::Pending;
    }
}
