<?php

namespace App\Events;

use App\Models\TicketComment;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a public reply or internal note is saved. The new-reply
 * notification listener (Phase 3) uses it.
 */
class CommentPosted implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public TicketComment $comment) {}
}
