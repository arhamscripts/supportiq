<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Fortify sends everyone to /dashboard after login; each role has its own home.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        return match ($request->user()->role) {
            Role::Agent => redirect()->route('agent.dashboard'),
            Role::Admin => redirect()->route('admin.analytics'),
            Role::Customer => Inertia::render('Dashboard'),
        };
    }
}
