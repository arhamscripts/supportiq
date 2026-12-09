<?php

namespace App\Support;

use App\Enums\AiUsageStatus;
use App\Models\AiUsageLog;

/**
 * AI usage log filters (FR-45). Unknown values fall back to "any".
 */
final readonly class AiUsageLogFilters
{
    public function __construct(
        public DateRange $range,
        public ?string $operation = null,
        public ?AiUsageStatus $status = null,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input): self
    {
        $operation = $input['operation'] ?? null;

        return new self(
            range: DateRange::fromArray($input),
            operation: is_string($operation) && array_key_exists($operation, AiUsageLog::OPERATIONS) ? $operation : null,
            status: is_string($input['status'] ?? null) ? AiUsageStatus::tryFrom($input['status']) : null,
        );
    }

    /**
     * @return array{range: string, from: string, to: string, operation: string, status: string}
     */
    public function toArray(): array
    {
        return [
            ...$this->range->toArray(),
            'operation' => $this->operation ?? '',
            'status' => $this->status->value ?? '',
        ];
    }
}
