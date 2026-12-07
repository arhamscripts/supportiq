<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Resources\TicketResource;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Fortify sends everyone to /dashboard after login; each role has its own home.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, TicketService $tickets): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->role !== Role::Customer) {
            return redirect()->route($user->role === Role::Agent ? 'agent.dashboard' : 'admin.analytics');
        }

        // PRD §10 page 3: open-ticket counts and recent activity.
        $dashboard = $tickets->customerDashboard($user);

        return Inertia::render('Dashboard', [
            'counts' => $dashboard['counts'],
            'recent' => TicketResource::collection($dashboard['recent']),
        ]);
    }
}
