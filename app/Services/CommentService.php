<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Events\CommentPosted;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Repositories\Contracts\TicketRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CommentService
{
    public function __construct(private TicketRepositoryInterface $tickets) {}

    /**
     * Post a public reply on a ticket (FR-14, FR-23).
     *
     * - The first public reply by staff sets first_response_at (FR-71).
     * - A customer reply on a ticket that was waiting on them, or already
     *   resolved, puts it back in the agents' queue as open.
     */
    public function addReply(Ticket $ticket, User $author, string $body, bool $aiAssisted = false): TicketComment
    {
        return DB::transaction(function () use ($ticket, $author, $body, $aiAssisted) {
            $comment = $this->tickets->addComment($ticket, [
                'user_id' => $author->id,
                'body' => $body,
                'is_internal' => false,
                'is_ai_assisted' => $aiAssisted,
            ]);

            $changes = [];

            if ($author->isStaff() && $ticket->first_response_at === null) {
                $changes['first_response_at'] = $comment->created_at;
            }

            if (! $author->isStaff() && in_array($ticket->status, [TicketStatus::WaitingOnCustomer, TicketStatus::Resolved], true)) {
                $changes['status'] = TicketStatus::Open;
                $changes['resolved_at'] = null;
            }

            // Always touch the ticket so "recently updated" lists reflect the reply.
            $changes === [] ? $this->tickets->touch($ticket) : $this->tickets->update($ticket, $changes);

            CommentPosted::dispatch($comment);

            return $comment;
        });
    }

    /**
     * FR-23: a note only staff can see. It does not count as a first
     * response and does not change the ticket status.
     */
    public function addInternalNote(Ticket $ticket, User $author, string $body): TicketComment
    {
        return DB::transaction(function () use ($ticket, $author, $body) {
            $comment = $this->tickets->addComment($ticket, [
                'user_id' => $author->id,
                'body' => $body,
                'is_internal' => true,
                'is_ai_assisted' => false,
            ]);

            $this->tickets->touch($ticket);

            CommentPosted::dispatch($comment);

            return $comment;
        });
    }
}
