<?php

namespace App\Http\Middleware;

use App\Http\Resources\NotificationResource;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            // FR-61: the bell's unread count on every page. The preview list is
            // optional: only loaded when the bell asks for it (partial reload).
            'notifications' => fn () => $request->user() ? [
                'unread' => app(NotificationService::class)->unreadCount($request->user()),
            ] : null,
            'notificationsPreview' => Inertia::optional(fn () => $request->user()
                ? NotificationResource::collection(app(NotificationService::class)->recent($request->user()))
                : []),
            // One-off success/error messages, shown as toasts (NFR-10).
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }
}
