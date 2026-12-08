<?php

namespace App\Http\Controllers;

use App\Http\Resources\HelpArticleResource;
use App\Services\KnowledgeBaseService;
use App\Support\Markdown;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public help centre (FR-51, PRD §10 page 7): guests and customers browse
 * and search published articles. Drafts and archived articles are a 404.
 */
class HelpCentreController extends Controller
{
    public function __construct(private KnowledgeBaseService $kb) {}

    public function index(Request $request): Response
    {
        $search = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';
        $category = $this->kb->findCategory(is_string($request->query('category')) ? $request->query('category') : null);

        return Inertia::render('Help/Index', [
            'articles' => HelpArticleResource::collection($this->kb->helpCentre($search, $category)),
            'categories' => $this->kb->helpCategories()->map(fn ($c) => [
                'name' => $c->name,
                'slug' => $c->slug,
                'count' => $c->published_articles_count,
            ]),
            'filters' => [
                'q' => $search,
                'category' => $category->slug ?? '',
            ],
        ]);
    }

    public function show(string $slug): Response
    {
        $article = $this->kb->findPublished($slug) ?? abort(404);

        return Inertia::render('Help/Show', [
            'article' => new HelpArticleResource($article),
            'html' => Markdown::toHtml($article->body),
            'related' => HelpArticleResource::collection($this->kb->related($article)),
        ]);
    }
}
