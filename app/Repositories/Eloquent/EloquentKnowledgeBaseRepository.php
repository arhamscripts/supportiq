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

    public function search(string $query, ?array $embedding, int $limit = 5): Collection
    {
        $query = trim($query);
        $candidates = (int) config('supportiq.ai.search.candidates');

        $keyword = $query === '' ? [] : KbArticle::query()
            ->published()
            ->select('id')
            ->search($query)
            ->orderByRelevance($query)
            ->limit($candidates)
            ->pluck('id')
            ->all();

        $semantic = $embedding === null ? [] : KbArticle::query()
            ->published()
            ->select('id')
            ->whereNotNull('embedding')
            // Cosine distance (<=>) is 1 - similarity; uses the HNSW index.
            ->whereVectorDistanceLessThan('embedding', $embedding, 1 - (float) config('supportiq.ai.search.min_similarity'))
            ->orderByVectorDistance('embedding', $embedding)
            ->limit($candidates)
            ->pluck('id')
            ->all();

        // Reciprocal rank fusion: an article high on either list ranks high,
        // and one on both lists ranks higher still. Semantic matches are
        // added first, so they win ties.
        $scores = [];
        foreach ([$semantic, $keyword] as $ranked) {
            foreach (array_values($ranked) as $rank => $id) {
                $scores[$id] = ($scores[$id] ?? 0) + 1 / (60 + $rank + 1);
            }
        }
        arsort($scores);
        $ids = array_slice(array_keys($scores), 0, $limit);

        if ($ids === []) {
            return new Collection;
        }

        $order = array_flip($ids);

        return KbArticle::query()
            ->select([...self::LIST_COLUMNS, 'body'])
            ->with('category:id,name')
            ->whereKey($ids)
            ->get()
            ->sortBy(fn (KbArticle $article) => $order[$article->id])
            ->values();
    }

    public function storeEmbedding(KbArticle $article, array $vector): void
    {
        $attributes = ['embedding' => json_encode($vector, JSON_THROW_ON_ERROR), 'embedded_at' => now()];

        // A base query, so updated_at keeps showing the last real edit.
        KbArticle::query()->whereKey($article->id)->toBase()->update($attributes);
        $article->forceFill($attributes)->syncOriginalAttributes(array_keys($attributes));
    }

    public function clearEmbedding(KbArticle $article): void
    {
        $attributes = ['embedding' => null, 'embedded_at' => null];

        KbArticle::query()->whereKey($article->id)->toBase()->update($attributes);
        $article->forceFill($attributes)->syncOriginalAttributes(array_keys($attributes));
    }

    public function publishedForEmbedding(bool $all = false): Collection
    {
        return KbArticle::query()
            ->published()
            ->select(self::LIST_COLUMNS)
            ->when(! $all, fn (Builder $q) => $q->whereNull('embedding'))
            ->orderBy('id')
            ->get();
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
