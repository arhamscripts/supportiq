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
}
