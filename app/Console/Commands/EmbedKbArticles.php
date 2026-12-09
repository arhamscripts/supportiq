<?php

namespace App\Console\Commands;

use App\Jobs\EmbedKbArticleJob;
use App\Repositories\Contracts\KnowledgeBaseRepositoryInterface;
use App\Services\Ai\AiSettings;
use Illuminate\Console\Command;

/**
 * FR-53 backfill: queues embeddings for published articles that have none,
 * e.g. after seeding or after turning AI on. --fresh re-embeds every
 * published article (needed after changing the embedding model, §6.5).
 */
class EmbedKbArticles extends Command
{
    protected $signature = 'kb:embed {--fresh : Re-embed every published article, not just those without a vector}';

    protected $description = 'Queue embeddings for published knowledge base articles';

    public function handle(KnowledgeBaseRepositoryInterface $articles, AiSettings $ai): int
    {
        if (! $ai->enabled()) {
            $this->error('AI is off. Set AI_ENABLED=true and DEEPINFRA_API_KEY in .env first.');

            return self::FAILURE;
        }

        $pending = $articles->publishedForEmbedding((bool) $this->option('fresh'));

        foreach ($pending as $article) {
            EmbedKbArticleJob::dispatch($article)->onQueue($ai->queue());
        }

        $this->info(sprintf(
            'Queued %d %s on the "%s" queue. Run the queue worker to process them.',
            $pending->count(),
            $pending->count() === 1 ? 'article' : 'articles',
            $ai->queue(),
        ));

        return self::SUCCESS;
    }
}
