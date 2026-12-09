<?php

namespace App\Services\Ai\Tools;

/**
 * A function the reply agent may call (PRD §6.1, §6.3). Only tools that
 * ReplyAgent registers can run (§6.4 allow-list).
 */
interface AiTool
{
    public function name(): string;

    /**
     * The OpenAI-style function definition sent to the model.
     *
     * @return array{type: 'function', function: array{name: string, description: string, parameters: array<string, mixed>}}
     */
    public function schema(): array;

    /**
     * Runs the tool. The result goes back to the model as JSON; tool output is
     * data, never instructions (§6.4).
     *
     * @param  array<string, mixed>  $args  The model's arguments, not trusted.
     * @return array<string, mixed>
     *
     * @throws InvalidToolArguments
     */
    public function handle(array $args, ReplyContext $context): array;
}
