<?php

namespace App\Http\Resources;

use App\Enums\KbArticleStatus;
use App\Models\AiSuggestion;
use App\Models\KbArticle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An AI reply draft for the ticket workspace's draft panel (FR-40–43).
 *
 * @mixin AiSuggestion
 */
class ReplyDraftResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $payload = $this->payload ?? [];

        return [
            'id' => $this->id,
            'state' => match (true) {
                $this->isRunning() => 'running',
                $this->isReviewable() => 'ready',
                default => $this->status->value,
            },
            'body' => $payload['body'] ?? null,
            'error' => $payload['error'] ?? null,
            // FR-42: the articles the draft is based on. Links only for
            // articles that are still published.
            'sources' => $this->whenLoaded('sources', fn () => $this->sources->map(fn (KbArticle $article) => [
                'id' => $article->id,
                'title' => $article->title,
                'url' => $article->status === KbArticleStatus::Published ? route('help.show', $article->slug) : null,
            ])->values()->all()),
            'requester' => $this->whenLoaded('requester', fn () => $this->requester ? [
                'id' => $this->requester->id,
                'name' => $this->requester->name,
            ] : null),
            'can_review' => (bool) $request->user()?->can('review', $this->resource),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
