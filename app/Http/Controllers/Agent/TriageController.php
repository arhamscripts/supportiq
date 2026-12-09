<?php

namespace App\Http\Controllers\Agent;

use App\Enums\AiSuggestionStatus;
use App\Enums\AiSuggestionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\AcceptTriageRequest;
use App\Models\AiSuggestion;
use App\Models\Ticket;
use App\Services\Ai\TriageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Review AI triage on the ticket workspace (FR-31, FR-32).
 */
class TriageController extends Controller
{
    public function __construct(private TriageService $triage) {}

    public function accept(AcceptTriageRequest $request, AiSuggestion $suggestion): RedirectResponse
    {
        abort_unless($suggestion->type === AiSuggestionType::Triage, 404);

        $status = $this->triage->accept($suggestion, $request->user(), $request->values());

        return back()->with('success', $status === AiSuggestionStatus::Edited
            ? 'Your edited triage was applied.'
            : 'AI triage applied.');
    }

    public function dismiss(Request $request, AiSuggestion $suggestion): RedirectResponse
    {
        abort_unless($suggestion->type === AiSuggestionType::Triage, 404);
        $this->authorize('review', $suggestion);

        $this->triage->dismiss($suggestion, $request->user());

        return back()->with('success', 'AI triage dismissed.');
    }

    /**
     * "Try again" after triage failed.
     */
    public function retry(Ticket $ticket): RedirectResponse
    {
        $this->authorize('update', $ticket);

        $this->triage->retry($ticket);

        return back()->with('success', 'AI triage queued again.');
    }
}
