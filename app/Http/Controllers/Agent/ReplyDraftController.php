<?php

namespace App\Http\Controllers\Agent;

use App\Enums\AiSuggestionStatus;
use App\Enums\AiSuggestionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApproveDraftRequest;
use App\Http\Requests\DiscardDraftRequest;
use App\Models\AiSuggestion;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Services\Ai\ReplyDraftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * AI reply drafts on the ticket workspace (FR-40–44, PRD §6.3). Requesting
 * and regenerating are rate limited (§6.4, the "ai-drafts" limiter).
 */
class ReplyDraftController extends Controller
{
    public function __construct(private ReplyDraftService $drafts) {}

    /**
     * "Draft with AI".
     */
    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('create', [AiSuggestion::class, $ticket]);
        // A draft is only useful if the agent can send it.
        $this->authorize('create', [TicketComment::class, $ticket, false]);

        $this->drafts->request($ticket, $request->user());

        return back()->with('success', 'The AI is drafting a reply.');
    }

    /**
     * "Approve & send": the only way a draft reaches the customer (FR-44).
     */
    public function approve(ApproveDraftRequest $request, AiSuggestion $suggestion): RedirectResponse
    {
        $this->ensureReplyDraft($suggestion);

        $status = $this->drafts->approve($suggestion, $request->user(), $request->validated('body'));

        return back()->with('success', $status === AiSuggestionStatus::Edited
            ? 'Your edited reply was sent.'
            : 'Reply sent.');
    }

    public function discard(DiscardDraftRequest $request, AiSuggestion $suggestion): RedirectResponse
    {
        $this->ensureReplyDraft($suggestion);

        $this->drafts->discard($suggestion, $request->user(), $request->validated('reason'));

        return back()->with('success', 'AI draft discarded.');
    }

    public function regenerate(Request $request, AiSuggestion $suggestion): RedirectResponse
    {
        $this->ensureReplyDraft($suggestion);
        $this->authorize('review', $suggestion);
        $this->authorize('create', [TicketComment::class, $suggestion->ticket, false]);

        $this->drafts->regenerate($suggestion, $request->user());

        return back()->with('success', 'The AI is drafting a new reply.');
    }

    private function ensureReplyDraft(AiSuggestion $suggestion): void
    {
        abort_unless($suggestion->type === AiSuggestionType::Reply, 404);
    }
}
