<?php

namespace App\Services\Ai;

use App\Services\Ai\Tools\AiTool;
use App\Services\Ai\Tools\GetTicketHistoryTool;
use App\Services\Ai\Tools\InvalidToolArguments;
use App\Services\Ai\Tools\ReplyContext;
use App\Services\Ai\Tools\SearchKnowledgeBaseTool;
use App\Services\Ai\Tools\SuggestReplyTool;

/**
 * The reply agent (FR-40–42, PRD §6.3): a bounded tool-calling loop. Each
 * step sends the conversation and the tool schemas; requested tools run and
 * their results are appended; suggest_reply ends the loop.
 *
 * Bounds (§6.4): at most 5 model calls and 6,000 tokens per draft. Only the
 * three registered tools can run.
 */
class ReplyAgent
{
    public function __construct(
        private LlmClientInterface $llm,
        private PromptBuilder $prompts,
        private PromptRedactor $redactor,
        private SearchKnowledgeBaseTool $searchTool,
        private GetTicketHistoryTool $historyTool,
        private SuggestReplyTool $suggestTool,
    ) {}

    /**
     * @return array{body: string, source_article_ids: list<int>, steps: int, tokens: int}
     *
     * @throws LlmException When the provider fails or a bound is reached.
     */
    public function draft(ReplyContext $context): array
    {
        $maxIterations = (int) config('supportiq.ai.reply.max_iterations');
        $maxTokens = (int) config('supportiq.ai.reply.max_total_tokens');
        $ticket = $context->ticket;

        /** @var array<string, AiTool> $tools */
        $tools = collect([$this->searchTool, $this->historyTool, $this->suggestTool])
            ->keyBy(fn (AiTool $tool) => $tool->name())
            ->all();

        $messages = [
            ['role' => 'system', 'content' => $this->prompts->render('reply-agent-system', [
                'max_iterations' => $maxIterations,
            ])],
            ['role' => 'user', 'content' => $this->prompts->render('reply-agent-user', [
                'reference' => (string) $ticket->reference,
                'status' => $ticket->status->label(),
                'category' => $ticket->category?->name ?? 'none',
                'ticket' => $this->prompts->quote('ticket', $this->redactor->ticketText($ticket)),
            ])],
        ];
        $schemas = array_values(array_map(fn (AiTool $tool) => $tool->schema(), $tools));
        $tokens = 0;

        for ($step = 1; $step <= $maxIterations; $step++) {
            // Checked before each call: a call already made is paid for, so a
            // finished draft from it is still used.
            if ($tokens >= $maxTokens) {
                throw new LlmException("The draft used its budget of {$maxTokens} tokens without finishing.");
            }

            $response = $this->llm->chat($messages, $context->callContext('reply_agent'), [
                'tools' => $schemas,
                'max_tokens' => (int) config('supportiq.ai.reply.max_tokens_per_call'),
                'temperature' => 0.3,
            ]);
            $tokens += $response->totalTokens;

            if ($response->toolCalls === []) {
                // A plain answer instead of a tool call: ask for the tool.
                $messages[] = ['role' => 'assistant', 'content' => (string) $response->content];
                $messages[] = ['role' => 'user', 'content' => 'Do not answer in plain text. Call suggest_reply with the finished reply.'];

                continue;
            }

            $messages[] = [
                'role' => 'assistant',
                'content' => $response->content,
                'tool_calls' => array_map(fn (array $call) => [
                    'id' => $call['id'],
                    'type' => 'function',
                    'function' => ['name' => $call['name'], 'arguments' => $call['arguments']],
                ], $response->toolCalls),
            ];

            foreach ($response->toolCalls as $call) {
                $tool = $tools[$call['name']] ?? null;
                $args = json_decode($call['arguments'], true);

                try {
                    if ($tool === null) {
                        throw new InvalidToolArguments(sprintf('Unknown tool "%s". Use one of: %s.', $call['name'], implode(', ', array_keys($tools))));
                    }

                    if (! is_array($args)) {
                        throw new InvalidToolArguments('The arguments must be a JSON object.');
                    }

                    $result = $tool->handle($args, $context);
                } catch (InvalidToolArguments $e) {
                    $result = ['error' => $e->getMessage()];
                }

                if ($tool === $this->suggestTool && ! isset($result['error'])) {
                    return [...$result, 'steps' => $step, 'tokens' => $tokens];
                }

                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => $call['id'],
                    'content' => (string) json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ];
            }
        }

        throw new LlmException("The AI did not finish a draft within {$maxIterations} steps.");
    }
}
