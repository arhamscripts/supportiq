<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Notifications page and mark-as-read (PRD §10 page 18, FR-61).
 */
class NotificationController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Notifications/Index', [
            'items' => NotificationResource::collection($this->notifications->paginate($request->user())),
        ]);
    }

    /**
     * Mark as read, then go to the ticket. Only the user's own notifications
     * resolve; anyone else's id is a 404.
     */
    public function open(Request $request, string $notification): RedirectResponse
    {
        return redirect($this->notifications->open($request->user(), $notification));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->notifications->markAllRead($request->user());

        return back()->with('success', 'All notifications marked as read.');
    }
}
