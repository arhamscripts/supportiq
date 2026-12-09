<?php

namespace App\Repositories\Contracts;

use App\Models\AiSuggestion;
use App\Models\Ticket;
use App\Models\User;

interface AiSuggestionRepositoryInterface
{
    /**
     * A new triage row, pending with no payload yet: "AI is triaging".
     */
    public function createTriage(Ticket $ticket): AiSuggestion;

    /**
     * The newest triage for the ticket, with its reviewer's name.
     */
    public function latestTriageFor(Ticket $ticket): ?AiSuggestion;

    /**
     * A new reply draft requested by an agent, pending with no payload yet:
     * "AI is drafting" (FR-40).
     */
    public function createReplyDraft(Ticket $ticket, User $agent): AiSuggestion;

    /**
     * The newest reply draft for the ticket, with who asked and its sources.
     */
    public function latestReplyFor(Ticket $ticket): ?AiSuggestion;

    /**
     * FR-42: the KB articles a draft was based on.
     *
     * @param  list<int>  $articleIds
     */
    public function syncSources(AiSuggestion $suggestion, array $articleIds): void;

    /**
     * Re-reads the suggestion with a row lock, inside a transaction, so two
     * agents can't review it at the same time.
     */
    public function lockForReview(AiSuggestion $suggestion): AiSuggestion;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(AiSuggestion $suggestion, array $attributes): AiSuggestion;
}
