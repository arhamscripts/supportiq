<?php

namespace App\Repositories\Contracts;

use App\Models\KbArticle;
use App\Support\KbArticleFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface KnowledgeBaseRepositoryInterface
{
    /**
     * Every article, for the staff list. Bodies are not loaded.
     *
     * @return LengthAwarePaginator<int, KbArticle>
     */
    public function paginateForStaff(KbArticleFilters $filters, int $perPage = 15): LengthAwarePaginator;

    /**
     * Number of articles per status value, e.g. ['draft' => 2, ...].
     *
     * @return array<string, int>
     */
    public function statusCounts(): array;

    /**
     * Published articles for the help centre, best match first when searching.
     *
     * @return LengthAwarePaginator<int, KbArticle>
     */
    public function paginatePublished(?string $search, ?int $categoryId, int $perPage = 12): LengthAwarePaginator;

    public function findPublishedBySlug(string $slug): ?KbArticle;

    /**
     * Other published articles in the same category, newest first.
     *
     * @return Collection<int, KbArticle>
     */
    public function relatedPublished(KbArticle $article, int $limit = 3): Collection;

    public function slugExists(string $slug, ?int $ignoreId = null): bool;

    /**
     * FR-52: the AI's KB search. Merges full-text matches with semantic
     * (pgvector cosine) matches, best first. Without an embedding it is
     * keyword-only. Published articles only.
     *
     * @param  list<float>|null  $embedding  The query's vector, or null.
     * @return Collection<int, KbArticle>
     */
    public function search(string $query, ?array $embedding, int $limit = 5): Collection;

    /**
     * FR-53: saves the vector without touching updated_at (it is not an edit).
     *
     * @param  list<float>  $vector
     */
    public function storeEmbedding(KbArticle $article, array $vector): void;

    /**
     * Drops an out-of-date vector after the title or body changed.
     */
    public function clearEmbedding(KbArticle $article): void;

    /**
     * Published articles to (re-)embed: those without a vector, or all.
     *
     * @return Collection<int, KbArticle>
     */
    public function publishedForEmbedding(bool $all = false): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): KbArticle;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(KbArticle $article, array $attributes): KbArticle;

    public function delete(KbArticle $article): void;
}
