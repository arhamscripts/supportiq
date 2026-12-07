<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Models\Ticket;
use App\Services\CommentService;
use Illuminate\Http\RedirectResponse;

class TicketCommentController extends Controller
{
    public function __construct(private CommentService $comments) {}

    /**
     * FR-14: the customer replies on their own ticket. Authorised in StoreCommentRequest.
     */
    public function store(StoreCommentRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->comments->addReply($ticket, $request->user(), $request->validated('body'));

        return back()->with('success', 'Reply sent.');
    }
}
