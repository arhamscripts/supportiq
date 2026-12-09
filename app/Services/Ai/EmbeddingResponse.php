<?php

namespace App\Services\Ai;

/**
 * Vectors from the embeddings endpoint, in the same order as the inputs.
 */
final readonly class EmbeddingResponse
{
    /**
     * @param  list<list<float>>  $vectors
     */
    public function __construct(
        public array $vectors,
        public int $promptTokens,
        public int $totalTokens,
        public int $latencyMs,
    ) {}

    public function withLatency(int $latencyMs): self
    {
        return new self($this->vectors, $this->promptTokens, $this->totalTokens, $latencyMs);
    }
}
