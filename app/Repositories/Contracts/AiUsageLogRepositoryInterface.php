<?php

namespace App\Repositories\Contracts;

use App\Models\AiUsageLog;

interface AiUsageLogRepositoryInterface
{
    /**
     * Append one row; logs are never updated (FR-45).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): AiUsageLog;
}
