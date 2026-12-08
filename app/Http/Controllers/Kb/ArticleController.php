<?php

namespace App\Http\Controllers\Kb;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveKbArticleRequest;
use App\Http\Resources\KbArticleResource;
use App\Models\KbArticle;
use App\Services\KnowledgeBaseService;
use App\Support\KbArticleFilters;
use App\Support\Markdown;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * KB article list and editor for agents and admins (FR-50, PRD §10 pages
 * 11–12). Publishing, archiving and deleting are admin-only (§11).
 */
class ArticleController extends Controller
{
    public function __construct(private KnowledgeBaseService $kb) {}

    public function index(Request $request): Response
    {
        $this->authorize('manage', KbArticle::class);

        $filters = KbArticleFilters::fromArray($request->query());

        return Inertia::render('Kb/Index', [
            'articles' => KbArticleResource::collection($this->kb->staffList($filters)),
            'filters' => $filters->toArray(),
            'counts' => $this->kb->statusCounts(),
            'categories' => $this->categories(),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', KbArticle::class);

        return Inertia::render('Kb/Form', [
            'article' => null,
            'categories' => $this->categories(),
            'can' => [
                'publish' => $request->user()->can('publish', KbArticle::class),
                'archive' => false,
                'delete' => false,
            ],
        ]);
    }

    public function store(SaveKbArticleRequest $request): RedirectResponse
    {
        $article = $this->kb->create($request->user(), $request->articleData(), $request->wantsToPublish());

        return to_route('kb.edit', $article)
            ->with('success', $request->wantsToPublish() ? 'Article published.' : 'Draft saved.');
    }

    public function edit(Request $request, KbArticle $article): Response
    {
        $this->authorize('update', $article);

        $user = $request->user();

        return Inertia::render('Kb/Form', [
            'article' => new KbArticleResource($article->load(['category:id,name', 'author:id,name'])),
            'categories' => $this->categories(),
            'can' => [
                'publish' => $user->can('publish', $article),
                'archive' => $user->can('archive', $article),
                'delete' => $user->can('delete', $article),
            ],
        ]);
    }

    public function update(SaveKbArticleRequest $request, KbArticle $article): RedirectResponse
    {
        $this->kb->update($article, $request->articleData(), $request->wantsToPublish());

        return back()->with('success', $request->wantsToPublish() ? 'Article published.' : 'Article saved.');
    }

    public function archive(KbArticle $article): RedirectResponse
    {
        $this->authorize('archive', $article);

        $this->kb->archive($article);

        return back()->with('success', 'Article archived. It is no longer in the help centre.');
    }

    public function destroy(KbArticle $article): RedirectResponse
    {
        $this->authorize('delete', $article);

        $this->kb->delete($article);

        return to_route('kb.index')->with('success', "\"{$article->title}\" deleted.");
    }

    /**
     * The editor's Preview tab: the same renderer as the help centre.
     */
    public function preview(Request $request): JsonResponse
    {
        $this->authorize('create', KbArticle::class);

        $data = $request->validate(['body' => ['present', 'nullable', 'string', 'max:50000']]);

        return response()->json(['html' => Markdown::toHtml((string) ($data['body'] ?? ''))]);
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function categories(): array
    {
        return $this->kb->categoryOptions()
            ->map(fn ($category) => ['id' => $category->id, 'name' => $category->name])
            ->values()
            ->all();
    }
}
