<?php

/*
| SupportIQ application settings. Validation, services and the UI all read
| these values, so limits are defined once.
*/

return [

    'tickets' => [
        // PRD M5 / NFR-06: ticket lists paginate at 25 per page.
        'per_page' => 25,
    ],

    'attachments' => [
        // NFR-04: private disk (storage/app/private), served only through
        // the authorised attachments.show route.
        'disk' => env('ATTACHMENTS_DISK', 'local'),

        // FR-10: up to 5 files of at most 5 MB each; images, PDF, TXT.
        'max_files' => 5,
        'max_kilobytes' => 5 * 1024,

        // Allowed extension => MIME types its contents may be detected as.
        // A .txt file is any plain text, so logs or exports that look like
        // CSV or JSON are accepted too.
        'types' => [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'txt' => ['text/plain', 'text/csv', 'application/json'],
        ],
    ],

    'analytics' => [
        // PRD M1: AI triage should be ready within 30 s of a ticket being
        // created; the dashboard shows the share that made it.
        'triage_target_seconds' => 30,
    ],

    'ai' => [
        // NFR-11: with AI off (or no API key), tickets work exactly as before
        // and no AI job is queued.
        'enabled' => (bool) env('AI_ENABLED', false),

        // §6.4: AI jobs run on their own queue, so they never hold up
        // notifications. Run the worker with --queue=ai,default.
        'queue' => 'ai',

        'triage' => [
            // §6.2: the summary is 1–2 sentences, at most 300 characters.
            'summary_max' => 300,
            'max_tokens' => 400,
        ],

        'reply' => [
            // §6.4: the agent loop stops after 5 model calls or 6,000 tokens.
            'max_iterations' => 5,
            'max_total_tokens' => 6000,
            'max_tokens_per_call' => 800,
            // §6.4: draft requests per agent per minute.
            'requests_per_minute' => 10,
        ],

        'search' => [
            // FR-52: the AI's KB search returns the top 3–5 published articles.
            'limit' => 5,
            // How many keyword and semantic matches are merged.
            'candidates' => 10,
            // Semantic matches less similar than this (cosine, 0–1) are dropped,
            // so an unrelated article is not returned just for being nearest.
            // Measured with Qwen3-Embedding-0.6B on the seeded articles: real
            // matches scored 0.43–0.81, unrelated ones 0.22–0.32.
            'min_similarity' => (float) env('AI_SEARCH_MIN_SIMILARITY', 0.35),
            'excerpt_length' => 400,
        ],
    ],

];
