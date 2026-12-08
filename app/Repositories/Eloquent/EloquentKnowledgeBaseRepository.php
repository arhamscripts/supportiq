<?php

namespace App\Repositories\Eloquent;

use App\Enums\KbArticleStatus;
use App\Models\KbArticle;
use App\Repositories\Contracts\KnowledgeBaseRepositoryInterface;
use App\Support\KbArticleFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentKnowledgeBaseRepository implements KnowledgeBaseRepositoryInterface
{
    /**
     * List columns: everything but the body and the embedding.
     */
    private const LIST_COLUMNS = [
        'id', 'author_id', 'category_id', 'title', 'slug', 'tags', 'status', 'published_at', 'created_at', 'updated_at',
    ];

    public function paginateForStaff(KbArticleFilters $filters, int $perPage = 15): LengthAwarePaginator
    {
        return KbArticle::query()
            ->select(self::LIST_COLUMNS)
            ->with(['category:id,name', 'author:id,name'])
            ->search($filters->search)
            ->when($filters->status, fn (Builder $q, KbArticleStatus $status) => $q->where('status', $status))
            ->when($filters->categoryId, fn (Builder $q, int $id) => $q->where('category_id', $id))
            ->when(
                $filters->search,
                fn (Builder $q, string $term) => $q->orderByRelevance($term),
                fn (Builder $q) => $q->latest('updated_at'),
            )
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function statusCounts(): array
    {
        $counts = KbArticle::query()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(KbArticleStatus::cases())
            ->mapWithKeys(fn (KbArticleStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)])
            ->all();
    }

    public function paginatePublished(?string $search, ?int $categoryId, int $perPage = 12): LengthAwarePaginator
    {
        return KbArticle::query()
            ->published()
            ->select([...self::LIST_COLUMNS, 'body'])
            ->with('category:id,name,slug')
            ->search($search)
            ->when($categoryId, fn (Builder $q, int $id) => $q->where('category_id', $id))
            ->when(
                $search !== null && trim($search) !== '',
                fn (Builder $q) => $q->orderByRelevance(trim((string) $search)),
                fn (Builder $q) => $q->latest('published_at'),
            )
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findPublishedBySlug(string $slug): ?KbArticle
    {
        return KbArticle::query()
            ->published()
            ->with('category:id,name,slug')
            ->where('slug', $slug)
            ->first();
    }

    public function relatedPublished(KbArticle $article, int $limit = 3): Collection
    {
        return KbArticle::query()
            ->published()
            ->select([...self::LIST_COLUMNS, 'body'])
            ->with('category:id,name,slug')
            ->where('category_id', $article->category_id)
            ->whereKeyNot($article->getKey())
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }

    public function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        return KbArticle::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $q, int $id) => $q->whereKeyNot($id))
            ->exists();
    }

    public function create(array $attributes): KbArticle
    {
        return KbArticle::create($attributes);
    }

    public function update(KbArticle $article, array $attributes): KbArticle
    {
        $article->update($attributes);

        return $article;
    }

    public function delete(KbArticle $article): void
    {
        $article->delete();
    }
}
