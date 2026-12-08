<?php

namespace App\Repositories\Eloquent;

use App\Enums\KbArticleStatus;
use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentCategoryRepository implements CategoryRepositoryInterface
{
    public function all(): Collection
    {
        return Category::query()->orderBy('name')->get();
    }

    public function allWithUsage(): Collection
    {
        return Category::query()
            ->withCount(['tickets', 'articles'])
            ->orderBy('name')
            ->get();
    }

    public function withPublishedArticles(): Collection
    {
        $published = fn (Builder $q) => $q->where('status', KbArticleStatus::Published);

        return Category::query()
            ->whereHas('articles', $published)
            ->withCount(['articles as published_articles_count' => $published])
            ->orderBy('name')
            ->get();
    }

    public function findBySlug(string $slug): ?Category
    {
        return Category::query()->where('slug', $slug)->first();
    }

    public function create(array $attributes): Category
    {
        return Category::create($attributes);
    }

    public function update(Category $category, array $attributes): Category
    {
        $category->update($attributes);

        return $category;
    }

    public function usageCount(Category $category): int
    {
        // withTrashed: a soft-deleted ticket still points at the category.
        return $category->tickets()->withTrashed()->count() + $category->articles()->count();
    }

    public function delete(Category $category): void
    {
        $category->delete();
    }
}
