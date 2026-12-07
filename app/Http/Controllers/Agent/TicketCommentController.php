<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStaffCommentRequest;
use App\Models\Ticket;
use App\Services\CommentService;
use Illuminate\Http\RedirectResponse;

/**
 * FR-23: public replies and internal notes from the ticket workspace.
 */
class TicketCommentController extends Controller
{
    public function __construct(private CommentService $comments) {}

    public function store(StoreStaffCommentRequest $request, Ticket $ticket): RedirectResponse
    {
        $body = $request->validated('body');

        if ($request->isInternal()) {
            $this->comments->addInternalNote($ticket, $request->user(), $body);

            return back()->with('success', 'Internal note added.');
        }

        $this->comments->addReply($ticket, $request->user(), $body);

        return back()->with('success', 'Reply sent.');
    }
}
