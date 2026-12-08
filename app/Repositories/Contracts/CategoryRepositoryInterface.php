<?php

namespace App\Repositories\Contracts;

use App\Models\Category;
use Illuminate\Support\Collection;

interface CategoryRepositoryInterface
{
    /**
     * @return Collection<int, Category>
     */
    public function all(): Collection;

    /**
     * With tickets_count and articles_count, for the admin table.
     *
     * @return Collection<int, Category>
     */
    public function allWithUsage(): Collection;

    /**
     * Categories with at least one published article, with
     * published_articles_count, for the help centre filter.
     *
     * @return Collection<int, Category>
     */
    public function withPublishedArticles(): Collection;

    public function findBySlug(string $slug): ?Category;

    /**
     * @param  array{name: string, slug?: string, description?: string|null}  $attributes
     */
    public function create(array $attributes): Category;

    /**
     * @param  array{name?: string, description?: string|null}  $attributes
     */
    public function update(Category $category, array $attributes): Category;

    /**
     * Tickets (including soft-deleted ones) plus KB articles in the category.
     */
    public function usageCount(Category $category): int;

    public function delete(Category $category): void;
}
