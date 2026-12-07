<?php

namespace App\Support;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;

/**
 * Ticket queue filters from the query string (FR-20).
 *
 * Unknown or malformed values fall back to the default instead of failing
 * validation: a stale bookmark should still open the queue.
 */
final readonly class TicketFilters
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_ALL = 'all';

    public const SORTS = ['updated', 'oldest', 'priority'];

    public function __construct(
        public ?string $search = null,
        /** 'active', 'all', or a TicketStatus value. */
        public string $status = self::STATUS_ACTIVE,
        public ?TicketPriority $priority = null,
        public ?int $categoryId = null,
        /** 'me', 'unassigned', or a user id. */
        public ?string $assignee = null,
        public string $sort = 'updated',
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input): self
    {
        $string = fn (string $key): ?string => is_string($input[$key] ?? null) && trim($input[$key]) !== ''
            ? trim($input[$key])
            : null;

        $status = $string('status');
        $assignee = $string('assignee');
        $category = $string('category');
        $sort = $string('sort');

        return new self(
            search: ($search = $string('q')) !== null ? mb_substr($search, 0, 100) : null,
            status: in_array($status, [self::STATUS_ACTIVE, self::STATUS_ALL], true) || TicketStatus::tryFrom((string) $status)
                ? $status
                : self::STATUS_ACTIVE,
            priority: TicketPriority::tryFrom((string) $string('priority')),
            categoryId: $category !== null && ctype_digit($category) ? (int) $category : null,
            assignee: in_array($assignee, ['me', 'unassigned'], true) || ($assignee !== null && ctype_digit($assignee))
                ? $assignee
                : null,
            sort: in_array($sort, self::SORTS, true) ? $sort : 'updated',
        );
    }

    /**
     * The applied filters, in query-string form, for the filter bar.
     *
     * @return array{q: string, status: string, priority: string, category: string, assignee: string, sort: string}
     */
    public function toArray(): array
    {
        return [
            'q' => $this->search ?? '',
            'status' => $this->status,
            'priority' => $this->priority->value ?? '',
            'category' => $this->categoryId !== null ? (string) $this->categoryId : '',
            'assignee' => $this->assignee ?? '',
            'sort' => $this->sort,
        ];
    }
}
