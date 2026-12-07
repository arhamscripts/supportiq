<?php

namespace App\Services;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Category management (PRD §10 page 15, admin only).
 */
class CategoryService
{
    public function __construct(private CategoryRepositoryInterface $categories) {}

    /**
     * @return Collection<int, Category>
     */
    public function listWithUsage(): Collection
    {
        return $this->categories->allWithUsage();
    }

    /**
     * @param  array{name: string, description?: string|null}  $data
     */
    public function create(array $data): Category
    {
        return $this->categories->create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'description' => $data['description'] ?? null,
        ]);
    }

    /**
     * The slug stays as it was: AI triage and links refer to it.
     *
     * @param  array{name: string, description?: string|null}  $data
     */
    public function update(Category $category, array $data): Category
    {
        return $this->categories->update($category, [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);
    }

    /**
     * Only unused categories can be deleted: KB articles block it at the
     * database level, and silently uncategorising tickets would lose data.
     *
     * @throws ValidationException
     */
    public function delete(Category $category): void
    {
        if ($this->categories->usageCount($category) > 0) {
            throw ValidationException::withMessages([
                'category' => "{$category->name} is still used by tickets or knowledge-base articles, so it can't be deleted.",
            ]);
        }

        $this->categories->delete($category);
    }
}
