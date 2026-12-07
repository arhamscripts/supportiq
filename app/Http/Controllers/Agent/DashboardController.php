<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Agent dashboard (PRD §10 page 8): my queue counts and unassigned tickets.
 */
class DashboardController extends Controller
{
    public function __construct(private TicketService $tickets) {}

    public function __invoke(Request $request): Response
    {
        $dashboard = $this->tickets->agentDashboard($request->user());

        return Inertia::render('Agent/Dashboard', [
            'counts' => $dashboard['counts'],
            'unassignedCount' => $dashboard['unassigned_count'],
            'unassigned' => TicketResource::collection($dashboard['unassigned']),
            'mine' => TicketResource::collection($dashboard['mine']),
        ]);
    }
}
