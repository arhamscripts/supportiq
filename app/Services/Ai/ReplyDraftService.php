<?php

namespace App\Services\Ai;

use App\Enums\AiSuggestionStatus;
use App\Jobs\GenerateReplyDraftJob;
use App\Models\AiSuggestion;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\Contracts\AiSuggestionRepositoryInterface;
use App\Repositories\Contracts\TicketRepositoryInterface;
use App\Services\ActivityLogger;
use App\Services\Ai\Tools\ReplyContext;
use App\Services\CommentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * AI reply drafts (FR-40–44, PRD §6.3): an agent asks for a draft, a queued
 * job runs the reply agent, and the agent then approves and sends, discards
 * (with a reason) or regenerates it. A draft never reaches the customer
 * without an agent's action (FR-44): the only path to a comment is approve().
 */
class ReplyDraftService
{
    public function __construct(
        private ReplyAgent $agent,
        private AiSettings $ai,
        private AiSuggestionRepositoryInterface $suggestions,
        private TicketRepositoryInterface $tickets,
        private CommentService $comments,
        private ActivityLogger $activity,
    ) {}

    public function enabled(): bool
    {
        return $this->ai->enabled();
    }

    /**
     * FR-40: creates the pending draft and queues the agent on the `ai` queue.
     *
     * @throws ValidationException
     */
    public function request(Ticket $ticket, User $agent): AiSuggestion
    {
        if (! $this->ai->enabled()) {
            throw ValidationException::withMessages(['draft' => 'AI drafting is turned off.']);
        }

        if ($this->suggestions->latestReplyFor($ticket)?->status === AiSuggestionStatus::Pending) {
            throw ValidationException::withMessages(['draft' => 'This ticket already has an AI draft. Send, regenerate or discard it first.']);
        }

        $draft = $this->suggestions->createReplyDraft($ticket, $agent);

        GenerateReplyDraftJob::dispatch($draft)->onQueue($this->ai->queue())->afterCommit();

        return $draft;
    }

    /**
     * Runs in GenerateReplyDraftJob.
     */
    public function run(AiSuggestion $draft): void
    {
        if (! $draft->isRunning()) {
            return;
        }

        $ticket = $draft->ticket;

        if ($ticket === null || ! $this->ai->enabled()) {
            $this->markFailed($draft, 'AI drafting is turned off or the ticket is gone.');

            return;
        }

        try {
            $result = $this->agent->draft(new ReplyContext($ticket, $draft));
        } catch (LlmException $e) {
            $this->markFailed($draft, $e->getMessage());

            return;
        }

        DB::transaction(function () use ($draft, $result) {
            $this->suggestions->update($draft, ['payload' => [
                'body' => $result['body'],
                'steps' => $result['steps'],
                'tokens' => $result['tokens'],
            ]]);
            $this->suggestions->syncSources($draft, $result['source_article_ids']);
        });
    }

    public function markFailed(AiSuggestion $draft, string $reason): void
    {
        $this->suggestions->update($draft, [
            'status' => AiSuggestionStatus::Failed,
            'payload' => ['error' => mb_substr($reason, 0, 500)],
        ]);
    }

    /**
     * The draft to show on the ticket page: one that is running or waiting
     * for review, or a failure no one has replied past yet.
     */
    public function current(Ticket $ticket): ?AiSuggestion
    {
        $draft = $this->suggestions->latestReplyFor($ticket);

        return match ($draft?->status) {
            AiSuggestionStatus::Pending => $draft,
            AiSuggestionStatus::Failed => $this->tickets->hasPublicReplySince($ticket, $draft->created_at) ? null : $draft,
            default => null,
        };
    }

    /**
     * FR-43: posts the (possibly edited) draft as a public, AI-assisted reply.
     * A changed body counts as edited for the acceptance rate (FR-72).
     *
     * @throws ValidationException
     */
    public function approve(AiSuggestion $draft, User $agent, string $body): AiSuggestionStatus
    {
        return DB::transaction(function () use ($draft, $agent, $body) {
            $draft = $this->reviewable($draft);
            $body = $this->normalise($body);
            $edited = $body !== $this->normalise((string) ($draft->payload['body'] ?? ''));
            $status = $edited ? AiSuggestionStatus::Edited : AiSuggestionStatus::Accepted;

            $this->comments->addReply($draft->ticket, $agent, $body, aiAssisted: true);

            $this->suggestions->update($draft, [
                'status' => $status,
                'reviewed_by' => $agent->id,
                'reviewed_at' => now(),
                'payload' => $edited ? [...$draft->payload, 'sent' => $body] : $draft->payload,
            ]);

            $this->activity->record($draft->ticket, $edited ? 'ai_draft_edited' : 'ai_draft_approved', actor: $agent);

            return $status;
        });
    }

    /**
     * FR-43: rejected drafts are kept, with the agent's reason.
     *
     * @throws ValidationException
     */
    public function discard(AiSuggestion $draft, User $agent, string $reason): void
    {
        DB::transaction(function () use ($draft, $agent, $reason) {
            $draft = $this->reviewable($draft);

            $this->suggestions->update($draft, [
                'status' => AiSuggestionStatus::Rejected,
                'reviewed_by' => $agent->id,
                'reviewed_at' => now(),
                'reject_reason' => $reason,
            ]);

            $this->activity->record($draft->ticket, 'ai_draft_discarded', new: ['reason' => $reason], actor: $agent);
        });
    }

    /**
     * Discards the draft and asks for a new one.
     *
     * @throws ValidationException
     */
    public function regenerate(AiSuggestion $draft, User $agent): AiSuggestion
    {
        return DB::transaction(function () use ($draft, $agent) {
            $this->discard($draft, $agent, 'Regenerated.');

            return $this->request($draft->ticket, $agent);
        });
    }

    /**
     * @throws ValidationException
     */
    private function reviewable(AiSuggestion $draft): AiSuggestion
    {
        $draft = $this->suggestions->lockForReview($draft);

        if (! $draft->isReviewable()) {
            throw ValidationException::withMessages(['draft' => 'This draft has already been sent or discarded.']);
        }

        return $draft;
    }

    private function normalise(string $text): string
    {
        return trim(str_replace("\r\n", "\n", $text));
    }
}
