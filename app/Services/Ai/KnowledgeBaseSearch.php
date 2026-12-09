<?php

namespace App\Services\Ai;

use App\Models\KbArticle;
use App\Repositories\Contracts\KnowledgeBaseRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * FR-52: hybrid KB search for the AI. Embeds the query and merges semantic
 * and keyword matches; if the embedding call fails, or AI is off, it falls
 * back to keyword search (T-18). Runs inside queued jobs only (NFR-08).
 */
class KnowledgeBaseSearch
{
    public function __construct(
        private KnowledgeBaseRepositoryInterface $articles,
        private EmbeddingService $embeddings,
        private AiSettings $ai,
    ) {}

    /**
     * @return Collection<int, KbArticle>
     */
    public function search(string $query, AiCallContext $context): Collection
    {
        $embedding = null;

        if ($this->ai->enabled()) {
            try {
                $embedding = $this->embeddings->forQuery($query, $context);
            } catch (LlmException) {
                // Logged by the client; keyword results are still useful.
            }
        }

        return $this->articles->search($query, $embedding, (int) config('supportiq.ai.search.limit'));
    }

    /**
     * Plain text from the Markdown body, for the model to read.
     */
    public function excerpt(KbArticle $article): string
    {
        $text = (string) preg_replace('/\[([^\]]*)\]\([^)]*\)/', '$1', $article->body);
        $text = (string) preg_replace('/[#*_`>|]+/', '', $text);
        $text = trim((string) preg_replace('/\s+/', ' ', $text));

        return Str::limit($text, (int) config('supportiq.ai.search.excerpt_length'));
    }
}
