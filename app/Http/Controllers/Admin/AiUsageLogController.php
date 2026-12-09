<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AiUsageStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AiUsageLogResource;
use App\Models\AiUsageLog;
use App\Repositories\Contracts\AiUsageLogRepositoryInterface;
use App\Support\AiUsageLogFilters;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * AI usage log (PRD §10 page 16, FR-45): every LLM and embedding call with
 * its tokens, latency and status; `?log=` opens one call in the drawer.
 */
class AiUsageLogController extends Controller
{
    public function __construct(private AiUsageLogRepositoryInterface $logs) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAiUsageLogs');

        $filters = AiUsageLogFilters::fromArray($request->query());
        $selected = $request->query('log');

        return Inertia::render('Admin/AiLogs/Index', [
            'logs' => fn () => AiUsageLogResource::collection($this->logs->paginate($filters)),
            'summary' => fn () => $this->logs->summary($filters),
            'selected' => function () use ($selected) {
                $log = is_string($selected) && ctype_digit($selected) ? $this->logs->find((int) $selected) : null;

                return $log ? new AiUsageLogResource($log) : null;
            },
            'filters' => $filters->toArray(),
            'operations' => collect(AiUsageLog::OPERATIONS)
                ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
                ->values(),
            'statuses' => array_map(fn (AiUsageStatus $status) => [
                'value' => $status->value,
                'label' => $status === AiUsageStatus::Success ? 'Success' : 'Error',
            ], AiUsageStatus::cases()),
        ]);
    }
}
