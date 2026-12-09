<?php

namespace App\Services\Ai;

use App\Enums\AiSuggestionStatus;
use App\Enums\TicketPriority;
use App\Jobs\TriageTicketJob;
use App\Models\AiSuggestion;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\Contracts\AiSuggestionRepositoryInterface;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Services\ActivityLogger;
use App\Services\TicketService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * AI triage (FR-30–32, PRD §6.2): suggests a category, priority and short
 * summary for a new ticket. Nothing changes on the ticket until an agent
 * accepts the suggestion (FR-31).
 */
class TriageService
{
    public function __construct(
        private LlmClientInterface $llm,
        private PromptBuilder $prompts,
        private AiSettings $ai,
        private AiSuggestionRepositoryInterface $suggestions,
        private CategoryRepositoryInterface $categories,
        private TicketService $tickets,
        private ActivityLogger $activity,
        private PromptRedactor $redactor,
    ) {}

    /**
     * Creates the pending suggestion and queues the job on the `ai` queue.
     * Does nothing when AI is off (NFR-11).
     */
    public function queue(Ticket $ticket): ?AiSuggestion
    {
        if (! $this->ai->enabled()) {
            return null;
        }

        $suggestion = $this->suggestions->createTriage($ticket);

        TriageTicketJob::dispatch($suggestion)->onQueue($this->ai->queue());

        return $suggestion;
    }

    /**
     * Runs in TriageTicketJob. Invalid output gets one retry, then the
     * suggestion is marked failed, as is any provider error (§6.2, FR-32).
     */
    public function run(AiSuggestion $suggestion): void
    {
        if (! $suggestion->isRunning()) {
            return;
        }

        $ticket = $suggestion->ticket;

        if ($ticket === null || ! $this->ai->enabled()) {
            $this->markFailed($suggestion, 'AI triage is turned off or the ticket is gone.');

            return;
        }

        $categories = $this->categories->all();
        $messages = [
            ['role' => 'system', 'content' => $this->prompts->render('triage-system', [
                'categories' => $categories->map(fn (Category $c) => "- {$c->slug}: {$c->name}".($c->description ? " ({$c->description})" : ''))->implode("\n"),
                'summary_max' => config('supportiq.ai.triage.summary_max'),
            ])],
            ['role' => 'user', 'content' => $this->prompts->render('triage-user', [
                'ticket' => $this->prompts->quote('ticket', $this->redactor->ticketText($ticket)),
            ])],
        ];
        $context = new AiCallContext('triage', null, $ticket->id, $suggestion->id);
        $error = null;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $response = $this->llm->chat($messages, $context, [
                    'json' => true,
                    'max_tokens' => config('supportiq.ai.triage.max_tokens'),
                    'temperature' => 0.2,
                ]);
            } catch (LlmException $e) {
                $this->markFailed($suggestion, $e->getMessage());

                return;
            }

            $result = $this->validate($response->content, $categories);

            if (is_array($result)) {
                $this->suggestions->update($suggestion, ['payload' => $result]);

                return;
            }

            $error = $result;
            // One retry, telling the model what was wrong.
            $messages[] = ['role' => 'assistant', 'content' => (string) $response->content];
            $messages[] = ['role' => 'user', 'content' => "That answer was invalid: {$error} Reply again with only the JSON object."];
        }

        $this->markFailed($suggestion, "The AI gave an invalid answer twice: {$error}");
    }

    /**
     * FR-32: "triage unavailable". The ticket itself is untouched.
     */
    public function markFailed(AiSuggestion $suggestion, string $reason): void
    {
        $this->suggestions->update($suggestion, [
            'status' => AiSuggestionStatus::Failed,
            'payload' => ['error' => mb_substr($reason, 0, 500)],
        ]);
    }

    /**
     * FR-31: applies the agent's choice to the ticket. If it differs from the
     * AI's suggestion, the suggestion counts as edited rather than accepted
     * (for the triage acceptance rate, FR-72).
     *
     * @param  array{category_id: int, priority: string, summary: string}  $values
     *
     * @throws ValidationException
     */
    public function accept(AiSuggestion $suggestion, User $agent, array $values): AiSuggestionStatus
    {
        return DB::transaction(function () use ($suggestion, $agent, $values) {
            $suggestion = $this->reviewable($suggestion);
            $ticket = $suggestion->ticket;
            $payload = $suggestion->payload;

            $suggested = $this->categories->findBySlug($payload['category']);
            $edited = $values['category_id'] !== $suggested?->id
                || $values['priority'] !== $payload['priority']
                || trim($values['summary']) !== $payload['summary'];
            $status = $edited ? AiSuggestionStatus::Edited : AiSuggestionStatus::Accepted;

            $this->tickets->updateAsStaff($ticket, $agent, [
                'category_id' => $values['category_id'],
                'priority' => $values['priority'],
            ]);
            $this->tickets->setAiSummary($ticket, trim($values['summary']));

            $this->suggestions->update($suggestion, [
                'status' => $status,
                'reviewed_by' => $agent->id,
                'reviewed_at' => now(),
                // Keep what the AI said; record what was applied.
                'payload' => [...$payload, 'applied' => [
                    'category_id' => $values['category_id'],
                    'priority' => $values['priority'],
                    'summary' => trim($values['summary']),
                ]],
            ]);

            $this->activity->record($ticket, $edited ? 'ai_triage_edited' : 'ai_triage_accepted', actor: $agent);

            return $status;
        });
    }

    /**
     * The agent doesn't want the suggestion; the ticket stays as it is.
     *
     * @throws ValidationException
     */
    public function dismiss(AiSuggestion $suggestion, User $agent): void
    {
        DB::transaction(function () use ($suggestion, $agent) {
            $suggestion = $this->reviewable($suggestion);

            $this->suggestions->update($suggestion, [
                'status' => AiSuggestionStatus::Rejected,
                'reviewed_by' => $agent->id,
                'reviewed_at' => now(),
            ]);

            $this->activity->record($suggestion->ticket, 'ai_triage_dismissed', actor: $agent);
        });
    }

    /**
     * Queues a fresh triage after a failure (or for a ticket created while
     * AI was off).
     *
     * @throws ValidationException
     */
    public function retry(Ticket $ticket): AiSuggestion
    {
        $latest = $this->suggestions->latestTriageFor($ticket);

        if (! $this->ai->enabled() || ($latest !== null && $latest->status !== AiSuggestionStatus::Failed)) {
            throw ValidationException::withMessages(['triage' => 'AI triage can only be retried after it failed.']);
        }

        return $this->queue($ticket);
    }

    public function latestFor(Ticket $ticket): ?AiSuggestion
    {
        return $this->suggestions->latestTriageFor($ticket);
    }

    public function enabled(): bool
    {
        return $this->ai->enabled();
    }

    /**
     * @return Collection<int, Category>
     */
    public function categories(): Collection
    {
        return $this->categories->all();
    }

    /**
     * Locks the row and checks it is still a finished, unreviewed suggestion.
     *
     * @throws ValidationException
     */
    private function reviewable(AiSuggestion $suggestion): AiSuggestion
    {
        $suggestion = $this->suggestions->lockForReview($suggestion);

        if (! $suggestion->isReviewable()) {
            throw ValidationException::withMessages(['triage' => 'This suggestion has already been reviewed.']);
        }

        return $suggestion;
    }

    /**
     * §6.2 step 4: category from the list, a valid priority, a non-empty
     * summary within the limit. Returns the clean payload, or why it failed.
     *
     * @param  Collection<int, Category>  $categories
     * @return array{category: string, priority: string, summary: string}|string
     */
    private function validate(?string $content, Collection $categories): array|string
    {
        // Some models wrap JSON in a Markdown code fence even in JSON mode.
        $json = trim((string) preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim((string) $content)));
        $data = json_decode($json, true);

        if (! is_array($data)) {
            return 'it was not a JSON object.';
        }

        $category = $data['category'] ?? null;
        $priority = $data['priority'] ?? null;
        $summary = is_string($data['summary'] ?? null) ? trim($data['summary']) : '';
        $max = (int) config('supportiq.ai.triage.summary_max');

        return match (true) {
            ! is_string($category) || ! $categories->contains('slug', $category) => sprintf('"category" must be one of: %s.', $categories->pluck('slug')->implode(', ')),
            ! is_string($priority) || TicketPriority::tryFrom($priority) === null => '"priority" must be low, medium, high or urgent.',
            $summary === '' => '"summary" is missing.',
            mb_strlen($summary) > $max => "\"summary\" is longer than {$max} characters.",
            default => ['category' => $category, 'priority' => $priority, 'summary' => $summary],
        };
    }
}
