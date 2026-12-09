<?php

namespace App\Services\Ai;

use App\Enums\KbArticleStatus;
use App\Models\KbArticle;
use App\Repositories\Contracts\KnowledgeBaseRepositoryInterface;
use Illuminate\Support\Str;

/**
 * Vectors for KB articles and search queries (PRD §6.1, FR-52, FR-53), from
 * Qwen3-Embedding-0.6B on DeepInfra. Every call is logged by the client.
 */
class EmbeddingService
{
    /**
     * Qwen3 embeddings work best when a query says what it is looking for;
     * documents are embedded as they are.
     */
    private const QUERY_INSTRUCTION = 'Instruct: Given a customer support question, retrieve help centre articles that answer it'."\n".'Query: ';

    /** Plenty for a help article; keeps one huge article from failing. */
    private const MAX_DOCUMENT_CHARS = 8000;

    public function __construct(
        private LlmClientInterface $llm,
        private AiSettings $ai,
        private KnowledgeBaseRepositoryInterface $articles,
    ) {}

    /**
     * EmbedKbArticleJob: stores the vector of a published article. Drafts and
     * archived articles are skipped; they are embedded when (re)published.
     *
     * @throws LlmException
     */
    public function embedArticle(KbArticle $article): bool
    {
        if ($article->status !== KbArticleStatus::Published || ! $this->ai->enabled()) {
            return false;
        }

        $text = Str::limit("{$article->title}\n\n{$article->body}", self::MAX_DOCUMENT_CHARS, '');
        $vector = $this->vector($text, new AiCallContext('embedding'));

        $this->articles->storeEmbedding($article, $vector);

        return true;
    }

    /**
     * @return list<float>
     *
     * @throws LlmException
     */
    public function forQuery(string $query, AiCallContext $context): array
    {
        return $this->vector(self::QUERY_INSTRUCTION.trim($query), $context);
    }

    /**
     * @return list<float>
     *
     * @throws LlmException
     */
    private function vector(string $text, AiCallContext $context): array
    {
        $vector = $this->llm->embed([$text], $context)->vectors[0];
        $expected = (int) config('services.deepinfra.embedding_dimensions');

        // kb_articles.embedding is vector(1024); anything else can't be stored
        // or compared (§6.5: change the model, re-embed everything).
        if (count($vector) !== $expected) {
            throw new LlmException(sprintf('The embedding has %d dimensions; %d were expected.', count($vector), $expected));
        }

        return $vector;
    }
}
