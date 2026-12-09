<?php

namespace App\Repositories\Contracts;

use App\Models\AiUsageLog;
use App\Support\AiUsageLogFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AiUsageLogRepositoryInterface
{
    /**
     * Append one row; logs are never updated (FR-45).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): AiUsageLog;

    /**
     * Newest first, with the user and ticket; the prompt and response are
     * left out of the list (they can be long) and loaded by find().
     *
     * @return LengthAwarePaginator<int, AiUsageLog>
     */
    public function paginate(AiUsageLogFilters $filters, int $perPage = 25): LengthAwarePaginator;

    /**
     * Totals for the filtered calls.
     *
     * @return array{calls: int, errors: int, tokens: int, average_latency_ms: int|null}
     */
    public function summary(AiUsageLogFilters $filters): array;

    public function find(int $id): ?AiUsageLog;
}
