<?php

return [

    // AI provider. Key lives in .env only, never in the repo.
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
    ],

    // Optional: Serper gives structured Google Maps listings (best for telling same-name businesses apart).
    // Without it, the app falls back to Gemini with Google Search grounding.
    'serper' => [
        'key' => env('SERPER_API_KEY'),
    ],

];
