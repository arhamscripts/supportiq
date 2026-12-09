<?php

namespace App\Jobs;

use App\Models\AiSuggestion;
use App\Services\Ai\TriageService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * FR-30: triages a new ticket on the `ai` queue, outside the web request
 * (NFR-08). Provider errors are handled by TriageService; the job's own
 * retries cover unexpected failures (§6.4: tries 2, backoff 10 s / 30 s).
 */
class TriageTicketJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /** @var list<int> */
    public array $backoff = [10, 30];

    /** The ticket (and so the suggestion) may be deleted before this runs. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public AiSuggestion $suggestion) {}

    public function handle(TriageService $triage): void
    {
        $triage->run($this->suggestion);
    }

    /**
     * Out of retries: show "triage unavailable" instead of a spinner forever.
     */
    public function failed(?Throwable $e): void
    {
        app(TriageService::class)->markFailed(
            $this->suggestion->refresh(),
            'The triage job failed: '.($e?->getMessage() ?? 'unknown error'),
        );
    }
}
