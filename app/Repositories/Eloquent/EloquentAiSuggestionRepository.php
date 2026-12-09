<?php

namespace App\Repositories\Eloquent;

use App\Enums\AiSuggestionStatus;
use App\Enums\AiSuggestionType;
use App\Models\AiSuggestion;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\Contracts\AiSuggestionRepositoryInterface;

class EloquentAiSuggestionRepository implements AiSuggestionRepositoryInterface
{
    public function createTriage(Ticket $ticket): AiSuggestion
    {
        return AiSuggestion::create([
            'ticket_id' => $ticket->id,
            'type' => AiSuggestionType::Triage,
            'status' => AiSuggestionStatus::Pending,
            'payload' => null,
        ]);
    }

    public function latestTriageFor(Ticket $ticket): ?AiSuggestion
    {
        return AiSuggestion::query()
            ->where('ticket_id', $ticket->id)
            ->where('type', AiSuggestionType::Triage)
            ->with('reviewer:id,name')
            ->latest('id')
            ->first();
    }

    public function createReplyDraft(Ticket $ticket, User $agent): AiSuggestion
    {
        return AiSuggestion::create([
            'ticket_id' => $ticket->id,
            'requested_by' => $agent->id,
            'type' => AiSuggestionType::Reply,
            'status' => AiSuggestionStatus::Pending,
            'payload' => null,
        ]);
    }

    public function latestReplyFor(Ticket $ticket): ?AiSuggestion
    {
        return AiSuggestion::query()
            ->where('ticket_id', $ticket->id)
            ->where('type', AiSuggestionType::Reply)
            ->with(['requester:id,name', 'sources' => fn ($q) => $q->select('kb_articles.id', 'title', 'slug', 'status')->orderBy('kb_articles.id')])
            ->latest('id')
            ->first();
    }

    public function syncSources(AiSuggestion $suggestion, array $articleIds): void
    {
        $suggestion->sources()->sync($articleIds);
    }

    public function lockForReview(AiSuggestion $suggestion): AiSuggestion
    {
        return AiSuggestion::query()->lockForUpdate()->findOrFail($suggestion->id);
    }

    public function update(AiSuggestion $suggestion, array $attributes): AiSuggestion
    {
        $suggestion->update($attributes);

        return $suggestion;
    }
}
