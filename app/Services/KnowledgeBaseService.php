<?php

namespace App\Services;

use App\Enums\KbArticleStatus;
use App\Models\Category;
use App\Models\KbArticle;
use App\Models\User;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\KnowledgeBaseRepositoryInterface;
use App\Support\KbArticleFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Knowledge base (FR-50, FR-51): staff write articles, admins publish and
 * archive them (PRD §11), and the help centre shows what is published.
 */
class KnowledgeBaseService
{
    public function __construct(
        private KnowledgeBaseRepositoryInterface $articles,
        private CategoryRepositoryInterface $categories,
    ) {}

    /**
     * @return LengthAwarePaginator<int, KbArticle>
     */
    public function staffList(KbArticleFilters $filters): LengthAwarePaginator
    {
        return $this->articles->paginateForStaff($filters);
    }

    /**
     * @return array<string, int>
     */
    public function statusCounts(): array
    {
        return $this->articles->statusCounts();
    }

    /**
     * @return Collection<int, Category>
     */
    public function categoryOptions(): Collection
    {
        return $this->categories->all();
    }

    /**
     * @return LengthAwarePaginator<int, KbArticle>
     */
    public function helpCentre(?string $search, ?Category $category): LengthAwarePaginator
    {
        return $this->articles->paginatePublished($search, $category?->id);
    }

    /**
     * @return Collection<int, Category>
     */
    public function helpCategories(): Collection
    {
        return $this->categories->withPublishedArticles();
    }

    public function findCategory(?string $slug): ?Category
    {
        return $slug !== null ? $this->categories->findBySlug($slug) : null;
    }

    public function findPublished(string $slug): ?KbArticle
    {
        return $this->articles->findPublishedBySlug($slug);
    }

    /**
     * @return Collection<int, KbArticle>
     */
    public function related(KbArticle $article): Collection
    {
        return $this->articles->relatedPublished($article);
    }

    /**
     * New articles start as drafts; admins may publish straight away.
     *
     * @param  array{title: string, category_id: int, body: string, tags?: list<string>}  $data
     */
    public function create(User $author, array $data, bool $publish = false): KbArticle
    {
        $article = $this->articles->create([
            'author_id' => $author->id,
            'category_id' => $data['category_id'],
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['title']),
            'body' => $data['body'],
            'tags' => $data['tags'] ?? [],
            'status' => KbArticleStatus::Draft,
        ]);

        if ($publish) {
            $this->publish($article);
        }

        return $article;
    }

    /**
     * @param  array{title: string, category_id: int, body: string, tags?: list<string>}  $data
     */
    public function update(KbArticle $article, array $data, bool $publish = false): KbArticle
    {
        $attributes = [
            'category_id' => $data['category_id'],
            'title' => $data['title'],
            'body' => $data['body'],
            'tags' => $data['tags'] ?? [],
        ];

        // The slug follows the title until the article is first published.
        // After that, links to it (help centre, AI replies) must keep working.
        if ($article->published_at === null && $data['title'] !== $article->title) {
            $attributes['slug'] = $this->uniqueSlug($data['title'], $article->id);
        }

        $this->articles->update($article, $attributes);

        if ($publish) {
            $this->publish($article);
        }

        return $article;
    }

    /**
     * Republishing an archived article keeps its first publication date.
     */
    public function publish(KbArticle $article): void
    {
        $this->articles->update($article, [
            'status' => KbArticleStatus::Published,
            'published_at' => $article->published_at ?? now(),
        ]);
    }

    /**
     * Hides the article from the help centre (and, from Phase 6, the AI).
     */
    public function archive(KbArticle $article): void
    {
        $this->articles->update($article, ['status' => KbArticleStatus::Archived]);
    }

    public function delete(KbArticle $article): void
    {
        $this->articles->delete($article);
    }

    /**
     * "Reset your password" → reset-your-password, or reset-your-password-2
     * when taken. Titles with no Latin letters fall back to "article".
     */
    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug(Str::limit($title, 180, '')) ?: 'article';
        $slug = $base;

        for ($n = 2; $this->articles->slugExists($slug, $ignoreId); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
