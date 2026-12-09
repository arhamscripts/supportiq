<?php

namespace App\Services\Ai;

/**
 * One chat completion: the text and/or the tools the model wants to call.
 */
final readonly class LlmResponse
{
    /**
     * @param  list<array{id: string, name: string, arguments: string}>  $toolCalls
     */
    public function __construct(
        public ?string $content,
        public array $toolCalls,
        public int $promptTokens,
        public int $completionTokens,
        public int $totalTokens,
        public int $latencyMs,
    ) {}

    public function withLatency(int $latencyMs): self
    {
        return new self($this->content, $this->toolCalls, $this->promptTokens, $this->completionTokens, $this->totalTokens, $latencyMs);
    }
}
