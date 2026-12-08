<?php

namespace App\Support;

use App\Enums\KbArticleStatus;

/**
 * Staff KB list filters from the query string (FR-50, PRD §10 page 11).
 * Like TicketFilters, bad values fall back to the defaults.
 */
final readonly class KbArticleFilters
{
    public const STATUS_ALL = 'all';

    public function __construct(
        public ?string $search = null,
        public ?KbArticleStatus $status = null,
        public ?int $categoryId = null,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input): self
    {
        $string = fn (string $key): ?string => is_string($input[$key] ?? null) && trim($input[$key]) !== ''
            ? trim($input[$key])
            : null;

        $category = $string('category');

        return new self(
            search: ($search = $string('q')) !== null ? mb_substr($search, 0, 100) : null,
            status: KbArticleStatus::tryFrom((string) $string('status')),
            categoryId: $category !== null && ctype_digit($category) ? (int) $category : null,
        );
    }

    /**
     * @return array{q: string, status: string, category: string}
     */
    public function toArray(): array
    {
        return [
            'q' => $this->search ?? '',
            'status' => $this->status->value ?? self::STATUS_ALL,
            'category' => $this->categoryId !== null ? (string) $this->categoryId : '',
        ];
    }
}
