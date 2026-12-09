<?php

namespace App\Repositories\Contracts;

use App\Enums\AiSuggestionType;
use App\Support\DateRange;

/**
 * Dashboard aggregates (FR-70–73). Each method is one Query Builder
 * aggregate (COUNT, AVG, GROUP BY) over the tickets or AI suggestions
 * created in the range; soft-deleted tickets are left out.
 */
interface AnalyticsRepositoryInterface
{
    /**
     * Ticket count per status value, for statuses that have any.
     *
     * @return array<string, int>
     */
    public function ticketsByStatus(DateRange $range): array;

    /**
     * Ticket count per category, largest first; `id` null is uncategorised.
     *
     * @return list<array{id: int|null, name: string|null, count: int}>
     */
    public function ticketsByCategory(DateRange $range): array;

    /**
     * Tickets created and resolved on each day that has any (Y-m-d keys).
     *
     * @return array{created: array<string, int>, resolved: array<string, int>}
     */
    public function ticketsPerDay(DateRange $range): array;

    /**
     * FR-71: created → first agent public reply, for tickets created in the
     * range. Times in seconds; null when nothing was answered.
     *
     * @return array{answered: int, unanswered: int, average_seconds: float|null, median_seconds: float|null}
     */
    public function firstResponse(DateRange $range): array;

    /**
     * FR-72: suggestions of one type by outcome. `waiting` is a finished
     * suggestion nobody has reviewed yet; `running` has no result yet.
     *
     * @return array{accepted: int, edited: int, rejected: int, waiting: int, running: int, failed: int}
     */
    public function suggestionOutcomes(AiSuggestionType $type, DateRange $range): array;

    /**
     * M2: reviewed triages, and how many kept the AI's category (accepted
     * as is, or edited without changing the category).
     *
     * @return array{reviewed: int, kept: int}
     */
    public function triageCategoryKept(DateRange $range): array;

    /**
     * M1: tickets with a successful triage call, and how many got it within
     * the given seconds of being created.
     *
     * @return array{triaged: int, on_time: int}
     */
    public function triageTiming(DateRange $range, int $withinSeconds): array;
}
