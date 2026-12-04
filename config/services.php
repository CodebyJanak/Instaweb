<?php

return [

    // AI provider. Key lives in .env only, never in the repo.
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
    ],

    // Web search providers (optional, first configured one is used).
    'serper' => [
        'key' => env('SERPER_API_KEY'),
    ],
    'google_cse' => [
        'key' => env('GOOGLE_CSE_KEY'),
        'cx' => env('GOOGLE_CSE_ID'),
    ],

];
