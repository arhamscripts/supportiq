<?php

namespace App\Jobs;

use App\Models\AiSuggestion;
use App\Services\Ai\ReplyDraftService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * FR-40: runs the reply agent for a draft an agent asked for (§6.1). Runs on
 * the `ai` queue, never inside the web request (NFR-08).
 */
class GenerateReplyDraftJob implements ShouldQueue
{
    use Queueable;

    /** §6.4 */
    public int $tries = 2;

    /** @var list<int> */
    public array $backoff = [10, 30];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public AiSuggestion $draft) {}

    public function handle(ReplyDraftService $drafts): void
    {
        $drafts->run($this->draft);
    }

    /**
     * Out of retries: show the failure instead of a spinner forever.
     */
    public function failed(?Throwable $e): void
    {
        app(ReplyDraftService::class)->markFailed(
            $this->draft->refresh(),
            'The draft job failed: '.($e?->getMessage() ?? 'unknown error'),
        );
    }
}
