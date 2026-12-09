<?php

namespace App\Repositories\Eloquent;

use App\Models\AiUsageLog;
use App\Repositories\Contracts\AiUsageLogRepositoryInterface;

class EloquentAiUsageLogRepository implements AiUsageLogRepositoryInterface
{
    public function create(array $attributes): AiUsageLog
    {
        return AiUsageLog::create($attributes);
    }
}
