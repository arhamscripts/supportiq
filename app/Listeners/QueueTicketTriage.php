<?php

namespace App\Listeners;

use App\Events\TicketCreated;
use App\Services\Ai\TriageService;

/**
 * PRD §6.2 step 2: a new ticket gets AI triage when AI is on. Runs after the
 * ticket's transaction commits; the AI call itself happens in the job.
 */
class QueueTicketTriage
{
    public function __construct(private TriageService $triage) {}

    public function handle(TicketCreated $event): void
    {
        $this->triage->queue($event->ticket);
    }
}
