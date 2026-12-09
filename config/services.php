<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // PRD §6.5: DeepInfra's OpenAI-compatible API. Model and URL come from
    // .env, so switching provider or model needs no code change (NFR-05).
    'deepinfra' => [
        'key' => env('DEEPINFRA_API_KEY'),
        'base_url' => env('AI_BASE_URL', 'https://api.deepinfra.com/v1/openai'),
        'chat_model' => env('AI_CHAT_MODEL', 'deepseek-ai/DeepSeek-V4.1-Flash-1017'),
        // §6.5: must match kb_articles.embedding (vector(1024)). Changing the
        // model means re-embedding: php artisan kb:embed --fresh.
        'embedding_model' => env('AI_EMBEDDING_MODEL', 'Qwen/Qwen3-Embedding-0.6B'),
        'embedding_dimensions' => (int) env('AI_EMBEDDING_DIMENSIONS', 1024),
        'timeout' => (int) env('AI_TIMEOUT', 30),
        // Retries after the first attempt, on connection errors, 429 and 5xx.
        'retries' => 2,
        'retry_delay_ms' => 1000,
    ],

];
