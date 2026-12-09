<?php

namespace App\Support;

/**
 * Global activity log filters (FR-62). Unknown values fall back to "any".
 */
final readonly class ActivityLogFilters
{
    /**
     * Filter value => label and the actions it covers.
     *
     * @var array<string, array{label: string, actions: list<string>}>
     */
    public const TYPES = [
        'created' => ['label' => 'Created', 'actions' => ['created']],
        'status' => ['label' => 'Status changes', 'actions' => ['status_changed']],
        'priority' => ['label' => 'Priority changes', 'actions' => ['priority_changed']],
        'category' => ['label' => 'Category changes', 'actions' => ['category_changed']],
        'assignment' => ['label' => 'Assignment', 'actions' => ['assigned']],
        'ai' => ['label' => 'AI accepted or rejected', 'actions' => [
            'ai_triage_accepted', 'ai_triage_edited', 'ai_triage_dismissed',
            'ai_draft_approved', 'ai_draft_edited', 'ai_draft_discarded',
        ]],
        'deleted' => ['label' => 'Deleted or restored', 'actions' => ['deleted', 'restored']],
    ];

    public function __construct(
        public DateRange $range,
        public ?string $type = null,
        /** A user id, or 'system' for actions with no user (the AI jobs). */
        public ?string $actor = null,
        /** Part of a ticket reference, e.g. "61" or "SIQ-000061". */
        public ?string $ticket = null,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input): self
    {
        $type = $input['type'] ?? null;
        $actor = $input['actor'] ?? null;
        $ticket = is_string($input['ticket'] ?? null) ? trim($input['ticket']) : '';

        return new self(
            range: DateRange::fromArray($input),
            type: is_string($type) && array_key_exists($type, self::TYPES) ? $type : null,
            actor: is_string($actor) && ($actor === 'system' || ctype_digit($actor)) ? $actor : null,
            ticket: $ticket !== '' ? mb_substr($ticket, 0, 20) : null,
        );
    }

    /**
     * @return list<string>|null
     */
    public function actions(): ?array
    {
        return $this->type === null ? null : self::TYPES[$this->type]['actions'];
    }

    /**
     * @return array{range: string, from: string, to: string, type: string, actor: string, ticket: string}
     */
    public function toArray(): array
    {
        return [
            ...$this->range->toArray(),
            'type' => $this->type ?? '',
            'actor' => $this->actor ?? '',
            'ticket' => $this->ticket ?? '',
        ];
    }
}
