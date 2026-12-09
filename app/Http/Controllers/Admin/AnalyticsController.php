<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use App\Support\DateRange;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin analytics (PRD §10 page 13, FR-70–74).
 */
class AnalyticsController extends Controller
{
    public function __construct(private AnalyticsService $analytics) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAnalytics');

        $range = DateRange::fromArray($request->query());

        return Inertia::render('Admin/Analytics/Index', [
            'filters' => $range->toArray(),
            'presets' => [
                ['value' => '7d', 'label' => 'Last 7 days'],
                ['value' => '30d', 'label' => 'Last 30 days'],
                ['value' => '90d', 'label' => 'Last 90 days'],
                ['value' => 'month', 'label' => 'This month'],
                ['value' => 'custom', 'label' => 'Custom range'],
            ],
            'maxDays' => DateRange::MAX_DAYS,
            'stats' => $this->analytics->dashboard($range),
        ]);
    }

    /**
     * FR-74: the same numbers the dashboard shows for the same range.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAnalytics');

        $range = DateRange::fromArray($request->query());
        $rows = $this->analytics->csvRows($range);
        $name = sprintf('supportiq-analytics-%s-to-%s.csv', $range->from->toDateString(), $range->to->toDateString());

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($out, $row, escape: '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
