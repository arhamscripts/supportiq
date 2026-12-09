<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityResource;
use App\Models\User;
use App\Repositories\Contracts\ActivityLogRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Support\ActivityLogFilters;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Global activity log (PRD §10 page 17, FR-62, NFR-15): every ticket change
 * by anyone, newest first.
 */
class ActivityLogController extends Controller
{
    public function __construct(
        private ActivityLogRepositoryInterface $activities,
        private UserRepositoryInterface $users,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewActivityLog');

        $filters = ActivityLogFilters::fromArray($request->query());

        return Inertia::render('Admin/Activity/Index', [
            'activities' => fn () => ActivityResource::collection($this->activities->paginate($filters)),
            'filters' => $filters->toArray(),
            'types' => collect(ActivityLogFilters::TYPES)
                ->map(fn (array $type, string $value) => ['value' => $value, 'label' => $type['label']])
                ->values(),
            'actors' => [
                ['value' => 'system', 'label' => 'System (AI jobs)'],
                ...$this->users->assignableStaff()->map(fn (User $user) => [
                    'value' => (string) $user->id,
                    'label' => $user->name,
                ]),
            ],
        ]);
    }
}
