<?php

namespace App\Services\Generation;

/** Gemini response schemas (UPPERCASE types). The model may only fill these shapes. */
final class SectionSchemas
{
    public static function copy(?string $only = null): array
    {
        $props = [
            'hero' => self::hero(),
            'about' => self::about(),
            'services' => self::services(),
            'faq' => self::faq(),
        ];

        if ($only !== null) {
            return ['type' => 'OBJECT', 'properties' => [$only => $props[$only]], 'required' => [$only]];
        }

        return [
            'type' => 'OBJECT',
            'properties' => [
                'meta' => self::meta(),
                'theme' => ['type' => 'STRING', 'enum' => array_keys(config('instaweb.themes'))],
            ] + $props,
            'required' => ['meta', 'theme', 'hero'],
        ];
    }

    private static function s(): array
    {
        return ['type' => 'STRING'];
    }

    private static function ids(): array
    {
        return ['type' => 'ARRAY', 'items' => ['type' => 'INTEGER']];
    }

    private static function meta(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => ['title' => self::s(), 'description' => self::s()],
            'required' => ['title', 'description'],
        ];
    }

    private static function hero(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'headline' => self::s(),
                'subheadline' => self::s(),
                'cta_label' => self::s(),
                'fact_ids' => self::ids(),
            ],
            'required' => ['headline', 'subheadline', 'cta_label', 'fact_ids'],
        ];
    }

    private static function about(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => ['title' => self::s(), 'body' => self::s(), 'fact_ids' => self::ids()],
            'required' => ['title', 'body', 'fact_ids'],
        ];
    }

    private static function services(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'title' => self::s(),
                'items' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => ['fact_id' => ['type' => 'INTEGER'], 'description' => self::s()],
                        'required' => ['fact_id', 'description'],
                    ],
                ],
            ],
            'required' => ['title', 'items'],
        ];
    }

    private static function faq(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'title' => self::s(),
                'items' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => ['question' => self::s(), 'answer' => self::s(), 'fact_ids' => self::ids()],
                        'required' => ['question', 'answer', 'fact_ids'],
                    ],
                ],
            ],
            'required' => ['title', 'items'],
        ];
    }
}
