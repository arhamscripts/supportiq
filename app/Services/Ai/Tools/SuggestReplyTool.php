<?php

namespace App\Services\Ai\Tools;

use Illuminate\Support\Str;

/**
 * suggest_reply (FR-41, §6.3): the model's final draft. Calling it ends the
 * loop; ReplyAgent stores the draft for an agent to review (FR-43).
 */
class SuggestReplyTool implements AiTool
{
    public const MAX_BODY = 10000;

    public function name(): string
    {
        return 'suggest_reply';
    }

    public function schema(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => $this->name(),
                'description' => 'Submit the finished reply for a support agent to review. Call this exactly once, when the reply is ready.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'body' => [
                            'type' => 'string',
                            'description' => 'The reply to the customer, in plain text.',
                        ],
                        'source_article_ids' => [
                            'type' => 'array',
                            'items' => ['type' => 'integer'],
                            'description' => 'IDs of the knowledge base articles the reply is based on. Empty if none.',
                        ],
                    ],
                    'required' => ['body', 'source_article_ids'],
                ],
            ],
        ];
    }

    /**
     * @return array{body: string, source_article_ids: list<int>}
     */
    public function handle(array $args, ReplyContext $context): array
    {
        $body = trim(is_string($args['body'] ?? null) ? $args['body'] : '');

        if (mb_strlen($body) < 2) {
            throw new InvalidToolArguments('"body" must contain the reply text.');
        }

        // Only articles this run actually found can be cited, so a made-up or
        // unpublished id never shows up as a source (FR-42).
        $sources = collect(is_array($args['source_article_ids'] ?? null) ? $args['source_article_ids'] : [])
            ->filter(fn ($id) => is_int($id) || (is_string($id) && ctype_digit($id)))
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $context->hasSeenArticle($id))
            ->unique()
            ->values()
            ->all();

        return [
            'body' => Str::limit($body, self::MAX_BODY, ''),
            'source_article_ids' => $sources,
        ];
    }
}
