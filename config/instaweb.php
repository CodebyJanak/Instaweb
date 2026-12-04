<?php

return [

    // Max size per uploaded file, in kilobytes.
    'max_upload_kb' => (int) env('INSTAWEB_MAX_UPLOAD_KB', 10240),

    // Timeout (seconds) when fetching a remote link.
    'fetch_timeout' => (int) env('INSTAWEB_FETCH_TIMEOUT', 12),

    // Max characters of raw text kept per source and sent to the AI.
    'max_source_chars' => 20000,

    // Themes a generated site can use.
    'themes' => [
        'modern' => ['label' => 'Modern', 'primary' => '#4F46E5', 'accent' => '#06B6D4', 'bg' => '#F8FAFC', 'ink' => '#0F172A', 'font' => 'Inter'],
        'warm' => ['label' => 'Warm', 'primary' => '#C2410C', 'accent' => '#F59E0B', 'bg' => '#FFFBF5', 'ink' => '#292524', 'font' => 'Lora'],
        'bold' => ['label' => 'Bold', 'primary' => '#111827', 'accent' => '#EF4444', 'bg' => '#FFFFFF', 'ink' => '#111827', 'font' => 'Poppins'],
    ],

    // Section types the generator may produce, in default order.
    'section_types' => ['hero', 'about', 'services', 'pricing', 'gallery', 'testimonials', 'faq', 'contact'],

];
