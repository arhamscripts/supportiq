<?php

namespace App\Services\Ai;

/**
 * What an LLM call is for, so its ai_usage_logs row can be traced back to
 * the user, ticket and suggestion (FR-45).
 */
final readonly class AiCallContext
{
    public function __construct(
        /** e.g. 'triage', 'reply_agent'. */
        public string $operation,
        /** Null for system work (queued triage). */
        public ?int $userId = null,
        public ?int $ticketId = null,
        public ?int $suggestionId = null,
    ) {}
}
