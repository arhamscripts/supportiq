<?php

namespace App\Services\Ai\Tools;

use App\Models\AiSuggestion;
use App\Models\Ticket;
use App\Services\Ai\AiCallContext;

/**
 * One reply-agent run. Tools get the ticket from here, never from the model,
 * so get_ticket_history can't be pointed at another ticket (§6.4).
 */
final class ReplyContext
{
    /**
     * Articles that search_knowledge_base returned in this run. Only these
     * can be cited as sources (FR-42).
     *
     * @var array<int, true>
     */
    private array $seenArticleIds = [];

    public function __construct(
        public readonly Ticket $ticket,
        public readonly AiSuggestion $draft,
    ) {}

    public function callContext(string $operation): AiCallContext
    {
        return new AiCallContext($operation, $this->draft->requested_by, $this->ticket->id, $this->draft->id);
    }

    /**
     * @param  iterable<int>  $ids
     */
    public function rememberArticles(iterable $ids): void
    {
        foreach ($ids as $id) {
            $this->seenArticleIds[(int) $id] = true;
        }
    }

    public function hasSeenArticle(int $id): bool
    {
        return isset($this->seenArticleIds[$id]);
    }
}
