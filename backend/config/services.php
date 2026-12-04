<?php

return [
    'ai' => [
        'provider' => env('AI_PROVIDER', 'openai'),
        'api_key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL', 'gpt-4o-mini'),
        'base_url' => env('AI_API_BASE_URL', 'https://api.openai.com/v1'),
        'demo_mode' => filter_var(env('AI_DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('AI_TIMEOUT_SECONDS', 20),
    ],
];
