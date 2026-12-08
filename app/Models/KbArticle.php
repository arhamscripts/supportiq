<?php

namespace App\Models;

use App\Enums\KbArticleStatus;
use Database\Factories\KbArticleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property KbArticleStatus $status
 */
class KbArticle extends Model
{
    /** @use HasFactory<KbArticleFactory> */
    use HasFactory;

    protected $fillable = [
        'author_id',
        'category_id',
        'title',
        'slug',
        'body',
        'tags',
        'status',
        'published_at',
    ];

    protected $attributes = [
        'status' => 'draft',
    ];

    /**
     * The 1,024-number vector is for search only; never serialise it.
     */
    protected $hidden = [
        'embedding',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'status' => KbArticleStatus::class,
            'published_at' => 'datetime',
            'embedded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * AI reply drafts that cited this article.
     *
     * @return BelongsToMany<AiSuggestion, $this>
     */
    public function suggestions(): BelongsToMany
    {
        return $this->belongsToMany(AiSuggestion::class, 'ai_suggestion_sources');
    }

    /**
     * @param  Builder<KbArticle>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', KbArticleStatus::Published);
    }

    /**
     * Keyword search (FR-51, NFR-07). Full-text matching uses the GIN index on
     * title + body, so "reset passwords" finds "Resetting your password". The
     * title LIKE catches partial words while someone is still typing ("pass").
     *
     * @param  Builder<KbArticle>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term) {
            $query->whereFullText(['title', 'body'], $term, ['language' => 'english', 'mode' => 'websearch'])
                ->orWhereLike('title', "%{$term}%");
        });
    }

    /**
     * Best matches first; a title match outweighs a body match. Partial-word
     * matches (rank 0) come last, newest first.
     *
     * @param  Builder<KbArticle>  $query
     */
    public function scopeOrderByRelevance(Builder $query, string $term): void
    {
        $query->orderByRaw(
            "ts_rank(setweight(to_tsvector('english', title), 'A') || setweight(to_tsvector('english', body), 'B'), websearch_to_tsquery('english', ?)) desc",
            [$term],
        )->latest('updated_at');
    }
}
