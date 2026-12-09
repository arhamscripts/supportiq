<?php

namespace App\Services\Ai;

/**
 * Whether AI features run (NFR-11): switched on with AI_ENABLED and only
 * usable with an API key. When off, nothing is queued and the ticket
 * workflow is unchanged.
 */
class AiSettings
{
    public function enabled(): bool
    {
        return (bool) config('supportiq.ai.enabled') && filled(config('services.deepinfra.key'));
    }

    public function queue(): string
    {
        return (string) config('supportiq.ai.queue', 'ai');
    }
}
