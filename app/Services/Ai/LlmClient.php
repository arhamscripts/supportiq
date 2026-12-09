<?php

namespace App\Services\Ai;

use App\Enums\AiUsageStatus;
use App\Repositories\Contracts\AiUsageLogRepositoryInterface;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * DeepInfra's OpenAI-compatible API (PRD §6.1, §6.5): chat completions and
 * embeddings. 30 s timeout, 2 retries with backoff on connection errors, 429
 * and 5xx, and one ai_usage_logs row per call, failures included (FR-45).
 */
class LlmClient implements LlmClientInterface
{
    public function __construct(private AiUsageLogRepositoryInterface $logs) {}

    public function chat(array $messages, AiCallContext $context, array $options = []): LlmResponse
    {
        $payload = array_filter([
            'model' => config('services.deepinfra.chat_model'),
            'messages' => $messages,
            'max_tokens' => $options['max_tokens'] ?? null,
            'temperature' => $options['temperature'] ?? null,
            'tools' => $options['tools'] ?? null,
            'response_format' => ($options['json'] ?? false) ? ['type' => 'json_object'] : null,
        ], fn ($value) => $value !== null);

        return $this->send('chat/completions', $payload, $context, fn ($json) => $this->parseChat($json), fn (LlmResponse $r) => $this->describeChat($r));
    }

    public function embed(array $inputs, AiCallContext $context): EmbeddingResponse
    {
        $payload = [
            'model' => config('services.deepinfra.embedding_model'),
            'input' => array_values($inputs),
            'encoding_format' => 'float',
        ];

        return $this->send('embeddings', $payload, $context, fn ($json) => $this->parseEmbeddings($json, count($inputs)), fn (EmbeddingResponse $r) => sprintf(
            '%d %s of %d dimensions',
            count($r->vectors),
            count($r->vectors) === 1 ? 'vector' : 'vectors',
            count($r->vectors[0] ?? []),
        ));
    }

    /**
     * One HTTP call with retries, logged once whatever the outcome.
     *
     * @template T of LlmResponse|EmbeddingResponse
     *
     * @param  array<string, mixed>  $payload
     * @param  Closure(mixed): T  $parse
     * @param  Closure(T): string  $describe
     * @return T
     *
     * @throws LlmException
     */
    private function send(string $endpoint, array $payload, AiCallContext $context, Closure $parse, Closure $describe): LlmResponse|EmbeddingResponse
    {
        $config = config('services.deepinfra');
        $started = hrtime(true);
        $response = null;
        $result = null;
        $error = null;

        try {
            if (blank($config['key'])) {
                throw new LlmException('The AI provider API key is not configured.');
            }

            $response = Http::baseUrl($config['base_url'])
                ->withToken($config['key'])
                ->acceptJson()
                ->timeout($config['timeout'])
                ->retry(
                    $config['retries'] + 1,
                    fn (int $attempt) => $config['retry_delay_ms'] * $attempt,
                    fn (Throwable $e) => $this->isTemporary($e),
                )
                ->post($endpoint, $payload)
                // retry() already throws after the last failed attempt; this
                // covers a non-2xx when retries are set to 0.
                ->throw();

            $result = $parse($response->json());
        } catch (ConnectionException $e) {
            $error = 'Could not reach the AI provider: '.$e->getMessage();
        } catch (RequestException $e) {
            $response = $e->response;
            $error = trim(sprintf('The AI provider returned HTTP %d. %s', $e->response->status(), $this->providerMessage($e->response)));
        } catch (LlmException $e) {
            $error = $e->getMessage();
        }

        $latency = (int) round((hrtime(true) - $started) / 1_000_000);

        $this->logs->create([
            'user_id' => $context->userId,
            'ticket_id' => $context->ticketId,
            'ai_suggestion_id' => $context->suggestionId,
            'operation' => $context->operation,
            'model' => $payload['model'],
            'prompt' => $this->encode(array_diff_key($payload, ['model' => true])),
            'response' => $result !== null ? $describe($result) : ($response?->body() !== null ? Str::limit($response->body(), 4000) : null),
            'prompt_tokens' => $result->promptTokens ?? 0,
            'completion_tokens' => $result instanceof LlmResponse ? $result->completionTokens : 0,
            'total_tokens' => $result->totalTokens ?? 0,
            'latency_ms' => $latency,
            'status' => $error === null ? AiUsageStatus::Success : AiUsageStatus::Error,
            'error_message' => $error,
        ]);

        if ($error !== null || $result === null) {
            throw new LlmException($error ?? 'The AI provider returned no answer.');
        }

        return $result->withLatency($latency);
    }

    /**
     * Worth another try: the network failed, or the provider is busy or down.
     * A 4xx (bad key, bad request) will fail the same way again.
     */
    private function isTemporary(Throwable $e): bool
    {
        return $e instanceof ConnectionException
            || ($e instanceof RequestException && ($e->response->serverError() || $e->response->status() === 429));
    }

    /**
     * @param  mixed  $json
     *
     * @throws LlmException
     */
    private function parseChat($json): LlmResponse
    {
        $message = is_array($json) ? ($json['choices'][0]['message'] ?? null) : null;

        if (! is_array($message)) {
            throw new LlmException('The AI provider returned an unexpected response.');
        }

        $toolCalls = [];
        foreach ($message['tool_calls'] ?? [] as $call) {
            $arguments = $call['function']['arguments'] ?? '{}';

            $toolCalls[] = [
                'id' => (string) ($call['id'] ?? ''),
                'name' => (string) ($call['function']['name'] ?? ''),
                // Some providers send the arguments as an object, not a string.
                'arguments' => is_string($arguments) ? $arguments : (string) json_encode($arguments),
            ];
        }

        $usage = $json['usage'] ?? [];

        return new LlmResponse(
            is_string($message['content'] ?? null) ? $message['content'] : null,
            $toolCalls,
            (int) ($usage['prompt_tokens'] ?? 0),
            (int) ($usage['completion_tokens'] ?? 0),
            (int) ($usage['total_tokens'] ?? 0),
            0,
        );
    }

    /**
     * @param  mixed  $json
     *
     * @throws LlmException
     */
    private function parseEmbeddings($json, int $expected): EmbeddingResponse
    {
        $data = is_array($json) ? ($json['data'] ?? null) : null;

        if (! is_array($data) || count($data) !== $expected) {
            throw new LlmException('The AI provider returned an unexpected embeddings response.');
        }

        // Each item says which input it belongs to.
        usort($data, fn ($a, $b) => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));

        $vectors = [];
        foreach ($data as $item) {
            $vector = $item['embedding'] ?? null;

            if (! is_array($vector) || $vector === [] || ! array_is_list($vector)) {
                throw new LlmException('The AI provider returned an empty embedding.');
            }

            $vectors[] = array_map('floatval', $vector);
        }

        $usage = $json['usage'] ?? [];

        return new EmbeddingResponse(
            $vectors,
            (int) ($usage['prompt_tokens'] ?? 0),
            (int) ($usage['total_tokens'] ?? $usage['prompt_tokens'] ?? 0),
            0,
        );
    }

    private function providerMessage(Response $response): string
    {
        $message = $response->json('error.message') ?? $response->json('detail');

        return is_string($message) ? Str::limit($message, 300) : '';
    }

    /**
     * What the log shows as the answer: the text, or the requested tool calls.
     */
    private function describeChat(LlmResponse $result): string
    {
        return $result->toolCalls === []
            ? (string) $result->content
            : $this->encode(['content' => $result->content, 'tool_calls' => $result->toolCalls]);
    }

    /**
     * @param  array<string, mixed>  $value
     */
    private function encode(array $value): string
    {
        return (string) json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
