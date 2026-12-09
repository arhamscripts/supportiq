<?php

namespace App\Jobs;

use App\Models\KbArticle;
use App\Services\Ai\EmbeddingService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * FR-53: embeds a published article so the AI's KB search can find it by
 * meaning. Runs on the `ai` queue; until it succeeds, the article is still
 * found by keyword.
 *
 * Unique per article: while one is waiting, queueing it again (another edit,
 * running kb:embed twice) adds nothing. The waiting job reloads the article
 * when it runs, so it embeds the latest text anyway.
 */
class EmbedKbArticleJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** §6.4 */
    public int $tries = 2;

    /** @var list<int> */
    public array $backoff = [10, 30];

    public bool $deleteWhenMissingModels = true;

    /** Seconds before a lost job's lock is released. */
    public int $uniqueFor = 3600;

    public function __construct(public KbArticle $article) {}

    public function uniqueId(): string
    {
        return (string) $this->article->id;
    }

    public function handle(EmbeddingService $embeddings): void
    {
        // A provider error fails the attempt, so the queue retries it and
        // records it in failed_jobs after the last one (NFR-12).
        $embeddings->embedArticle($this->article);
    }
}
