<?php

namespace App\Http\Resources;

use App\Enums\AiSuggestionStatus;
use App\Enums\TicketPriority;
use App\Models\AiSuggestion;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * The AI triage card on the ticket workspace (FR-31). Staff only.
 *
 * `state` is what the card shows: running (queued or in progress), ready
 * (waiting for review), accepted, edited, dismissed or failed.
 *
 * @mixin AiSuggestion
 */
class TriageResource extends JsonResource
{
    /**
     * @param  Collection<int, Category>  $categories  To turn the slug into an id and name.
     */
    public function __construct(AiSuggestion $resource, private Collection $categories)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $payload = $this->payload ?? [];
        $category = isset($payload['category']) ? $this->categories->firstWhere('slug', $payload['category']) : null;
        $priority = isset($payload['priority']) ? TicketPriority::tryFrom($payload['priority']) : null;

        return [
            'id' => $this->id,
            'state' => match (true) {
                $this->isRunning() => 'running',
                $this->isReviewable() => 'ready',
                $this->status === AiSuggestionStatus::Rejected => 'dismissed',
                default => $this->status->value,
            },
            'category' => $category ? ['id' => $category->id, 'name' => $category->name] : null,
            'priority' => $priority ? ['value' => $priority->value, 'label' => $priority->label()] : null,
            // After review: the summary as the agent applied it.
            'summary' => $payload['applied']['summary'] ?? $payload['summary'] ?? null,
            'reviewer' => $this->whenLoaded('reviewer', fn () => $this->reviewer ? [
                'id' => $this->reviewer->id,
                'name' => $this->reviewer->name,
            ] : null),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'can_review' => (bool) $request->user()?->can('review', $this->resource),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
