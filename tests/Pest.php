<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * AI helpers (PRD §6.4: every AI test fakes the provider with Http::fake).
 */
function enableAi(): void
{
    config(['supportiq.ai.enabled' => true, 'services.deepinfra.key' => 'test-key']);
}

/** An OpenAI-style chat completion with a text answer. */
function chatReply(string $content, int $prompt = 120, int $completion = 30): array
{
    return [
        'choices' => [['message' => ['role' => 'assistant', 'content' => $content]]],
        'usage' => ['prompt_tokens' => $prompt, 'completion_tokens' => $completion, 'total_tokens' => $prompt + $completion],
    ];
}

/** A chat completion in which the model calls one tool. */
function toolCallReply(string $name, array $arguments, int $totalTokens = 500, string $id = 'call_1'): array
{
    return [
        'choices' => [['message' => [
            'role' => 'assistant',
            'content' => null,
            'tool_calls' => [['id' => $id, 'type' => 'function', 'function' => ['name' => $name, 'arguments' => json_encode($arguments)]]],
        ]]],
        'usage' => ['prompt_tokens' => $totalTokens - 50, 'completion_tokens' => 50, 'total_tokens' => $totalTokens],
    ];
}

/**
 * A 1,024-number unit vector pointing mostly along one axis, so tests can say
 * which texts are "about the same thing".
 *
 * @return list<float>
 */
function fakeVector(int $axis, int $nearAxis = -1): array
{
    $vector = array_fill(0, 1024, 0.0);
    $vector[$axis] = 1.0;

    if ($nearAxis >= 0) {
        $vector[$nearAxis] = 0.3;
    }

    $length = sqrt(array_sum(array_map(fn (float $v) => $v * $v, $vector)));

    return array_map(fn (float $v) => $v / $length, $vector);
}

/** An OpenAI-style embeddings response. */
function embeddingReply(array ...$vectors): array
{
    return [
        'data' => array_map(fn (array $v, int $i) => ['object' => 'embedding', 'index' => $i, 'embedding' => $v], $vectors, array_keys($vectors)),
        'usage' => ['prompt_tokens' => 12, 'total_tokens' => 12],
    ];
}
