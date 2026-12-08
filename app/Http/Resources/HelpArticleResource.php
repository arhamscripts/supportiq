<?php

namespace App\Http\Resources;

use App\Models\KbArticle;
use App\Support\Markdown;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A published article as the help centre shows it (FR-51): no status,
 * author or raw Markdown. The article page passes its HTML separately.
 *
 * @mixin KbArticle
 */
class HelpArticleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => Markdown::excerpt($this->body),
            'tags' => $this->tags ?? [],
            'category' => $this->whenLoaded('category', fn () => $this->category ? [
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ] : null),
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
