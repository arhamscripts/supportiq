<?php

namespace App\Services\Ai\Tools;

use App\Models\KbArticle;
use App\Services\Ai\KnowledgeBaseSearch;
use Illuminate\Support\Str;

/**
 * search_knowledge_base (FR-41, §6.3): the top 3–5 published articles for a
 * query, as id, title and excerpt.
 */
class SearchKnowledgeBaseTool implements AiTool
{
    public function __construct(private KnowledgeBaseSearch $search) {}

    public function name(): string
    {
        return 'search_knowledge_base';
    }

    public function schema(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => $this->name(),
                'description' => 'Search the published help centre articles. Returns up to 5 articles (id, title, excerpt), best match first. Search before answering, and cite only articles returned here.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => [
                            'type' => 'string',
                            'description' => 'What to look for, in plain words, e.g. "refund for a double charge".',
                        ],
                    ],
                    'required' => ['query'],
                ],
            ],
        ];
    }

    public function handle(array $args, ReplyContext $context): array
    {
        $query = trim(is_string($args['query'] ?? null) ? $args['query'] : '');

        if ($query === '') {
            throw new InvalidToolArguments('"query" must be a non-empty string.');
        }

        $articles = $this->search->search(Str::limit($query, 300, ''), $context->callContext('kb_search'));
        $context->rememberArticles($articles->pluck('id'));

        return [
            'query' => $query,
            'articles' => $articles->map(fn (KbArticle $article) => [
                'id' => $article->id,
                'title' => $article->title,
                'category' => $article->category?->name,
                'excerpt' => $this->search->excerpt($article),
            ])->all(),
        ];
    }
}
