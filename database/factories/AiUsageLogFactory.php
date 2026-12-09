<?php

namespace Database\Factories;

use App\Enums\AiUsageStatus;
use App\Models\AiUsageLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiUsageLog>
 */
class AiUsageLogFactory extends Factory
{
    public function definition(): array
    {
        $prompt = fake()->numberBetween(800, 2000);
        $completion = fake()->numberBetween(50, 400);

        return [
            'user_id' => null,
            'ticket_id' => null,
            'ai_suggestion_id' => null,
            'operation' => 'triage',
            'model' => 'deepseek-ai/DeepSeek-V4.1-Flash-1017',
            'prompt' => fake()->paragraph(),
            'response' => '{}',
            'prompt_tokens' => $prompt,
            'completion_tokens' => $completion,
            'total_tokens' => $prompt + $completion,
            'latency_ms' => fake()->numberBetween(400, 6000),
            'status' => AiUsageStatus::Success,
            'error_message' => null,
        ];
    }

    public function failed(): static
    {
        return $this->state(fn () => [
            'response' => null,
            'completion_tokens' => 0,
            'status' => AiUsageStatus::Error,
            'error_message' => 'The AI provider returned HTTP 500. Service temporarily unavailable',
        ]);
    }
}
