<?php

namespace App\Services\Ai;

/**
 * Provider-agnostic AI client (PRD §6.1). Every call is logged in
 * ai_usage_logs, successful or not (FR-45).
 */
interface LlmClientInterface
{
    /**
     * @param  list<array<string, mixed>>  $messages  OpenAI-style chat messages, tool results included.
     * @param  array{json?: bool, max_tokens?: int, temperature?: float, tools?: list<array<string, mixed>>}  $options
     *
     * @throws LlmException
     */
    public function chat(array $messages, AiCallContext $context, array $options = []): LlmResponse;

    /**
     * @param  list<string>  $inputs
     *
     * @throws LlmException
     */
    public function embed(array $inputs, AiCallContext $context): EmbeddingResponse;
}
