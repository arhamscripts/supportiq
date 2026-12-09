<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateTicketRequest;
use App\Http\Resources\ActivityResource;
use App\Http\Resources\ReplyDraftResource;
use App\Http\Resources\TicketResource;
use App\Http\Resources\TriageResource;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Services\Ai\ReplyDraftService;
use App\Services\Ai\TriageService;
use App\Services\TicketService;
use App\Support\TicketFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ticket queue and workspace for agents and admins (FR-20–23).
 */
class TicketController extends Controller
{
    public function __construct(
        private TicketService $tickets,
        private TriageService $triage,
        private ReplyDraftService $drafts,
    ) {}

    public function index(Request $request): Response
    {
        $filters = TicketFilters::fromArray($request->query());

        return Inertia::render('Agent/Tickets/Index', [
            'tickets' => TicketResource::collection($this->tickets->staffQueue($filters, $request->user())),
            'filters' => $filters->toArray(),
            'options' => $this->tickets->staffOptions(),
        ]);
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        $this->authorize('view', $ticket);

        $user = $request->user();

        // Closures, so the triage card and draft panel can poll (only:
        // ['triage'] / ['draft']) without reloading the whole conversation.
        return Inertia::render('Agent/Tickets/Show', [
            'ticket' => fn () => new TicketResource($this->tickets->conversationFor($ticket, $user)),
            'activity' => fn () => ActivityResource::collection($this->tickets->activityFor($ticket)),
            'options' => fn () => $this->tickets->staffOptions(),
            'triage' => fn () => ($triage = $this->triage->latestFor($ticket))
                ? new TriageResource($triage, $this->triage->categories())
                : null,
            'draft' => fn () => ($draft = $this->drafts->current($ticket))
                ? new ReplyDraftResource($draft)
                : null,
            'ai' => fn () => ['enabled' => $this->triage->enabled()],
            'can' => fn () => [
                'update' => $user->can('update', $ticket),
                'assign' => $user->can('assign', $ticket),
                'reply' => $user->can('create', [TicketComment::class, $ticket, false]),
                'note' => $user->can('create', [TicketComment::class, $ticket, true]),
                'delete' => $user->can('delete', $ticket),
            ],
        ]);
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $changed = $this->tickets->updateAsStaff($ticket, $request->user(), $request->changes());

        return $changed ? back()->with('success', 'Ticket updated.') : back();
    }

    public function destroy(Ticket $ticket): RedirectResponse
    {
        $this->authorize('delete', $ticket);

        $this->tickets->delete($ticket);

        return to_route('agent.tickets.index')->with('success', "Ticket {$ticket->reference} deleted.");
    }
}
