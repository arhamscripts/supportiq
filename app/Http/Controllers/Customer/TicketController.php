<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Customer ticket pages (PRD §10 pages 4–6; FR-10, FR-13, FR-14).
 */
class TicketController extends Controller
{
    public function __construct(private TicketService $tickets) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Ticket::class);

        return Inertia::render('Customer/Tickets/Index', [
            'tickets' => TicketResource::collection($this->tickets->paginateForCustomer($request->user())),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Ticket::class);

        return Inertia::render('Customer/Tickets/Create', [
            'categories' => $this->tickets->categoryOptions(),
            'limits' => [
                'max_files' => config('supportiq.attachments.max_files'),
                'max_kilobytes' => config('supportiq.attachments.max_kilobytes'),
                'extensions' => array_keys(config('supportiq.attachments.types')),
            ],
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $ticket = $this->tickets->create(
            $request->user(),
            $request->safe()->only(['subject', 'description', 'category_id']),
            $request->file('attachments', []),
        );

        return to_route('tickets.show', $ticket)
            ->with('success', "Ticket {$ticket->reference} created. We'll reply as soon as we can.");
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        $this->authorize('view', $ticket);

        $user = $request->user();

        return Inertia::render('Customer/Tickets/Show', [
            'ticket' => new TicketResource($this->tickets->conversationFor($ticket, $user)),
            'can' => [
                'reply' => $user->can('create', [TicketComment::class, $ticket, false]),
                'close' => $user->can('close', $ticket),
                'reopen' => $user->can('reopen', $ticket),
            ],
        ]);
    }

    public function close(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('close', $ticket);

        $this->tickets->close($ticket, $request->user());

        return back()->with('success', 'Ticket closed.');
    }

    public function reopen(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('reopen', $ticket);

        $this->tickets->reopen($ticket, $request->user());

        return back()->with('success', 'Ticket reopened.');
    }
}
