<?php

namespace App\Services;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Turns the editor form into clean section content.
 * The owner may write anything about their own business, but shapes, sizes and ids are enforced.
 */
class SectionEditor
{
    /** @return array<string,mixed> */
    public function clean(string $type, array $in, array $old): array
    {
        return match ($type) {
            'hero' => [
                'headline' => $this->s($in['headline'] ?? '', 120) ?: (string) ($old['headline'] ?? ''),
                'subheadline' => $this->s($in['subheadline'] ?? '', 220),
                'cta_label' => $this->s($in['cta_label'] ?? '', 30) ?: 'Contact us',
                'fact_ids' => $old['fact_ids'] ?? [],
            ],
            'about' => [
                'title' => $this->s($in['title'] ?? '', 60) ?: 'About us',
                'body' => $this->s($in['body'] ?? '', 3000),
                'fact_ids' => $old['fact_ids'] ?? [],
            ],
            'services' => [
                'title' => $this->s($in['title'] ?? '', 60) ?: 'Our services',
                'items' => $this->items($in['items'] ?? [], ['name' => 200, 'description' => 400], 'name'),
            ],
            'pricing' => [
                'title' => $this->s($in['title'] ?? '', 60) ?: 'Pricing',
                'items' => $this->items($in['items'] ?? [], ['name' => 200, 'price' => 80], 'name'),
            ],
            'testimonials' => [
                'title' => $this->s($in['title'] ?? '', 60) ?: 'What customers say',
                'items' => $this->items($in['items'] ?? [], ['quote' => 600, 'author' => 80], 'quote'),
            ],
            'faq' => [
                'title' => $this->s($in['title'] ?? '', 60) ?: 'Frequently asked questions',
                'items' => array_values(array_filter(
                    $this->items($in['items'] ?? [], ['question' => 200, 'answer' => 600], 'question'),
                    fn (array $i) => $i['answer'] !== '',
                )),
            ],
            'gallery' => $this->gallery($in, $old),
            'contact' => [
                'title' => $this->s($in['title'] ?? '', 60) ?: 'Get in touch',
                'phones' => $this->lines($in['phones'] ?? '', 6, 40),
                'emails' => array_values(array_filter(
                    $this->lines($in['emails'] ?? '', 6, 120),
                    fn (string $e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false,
                )),
                'whatsapp' => $this->s($in['whatsapp'] ?? '', 40) ?: null,
                'address' => $this->s($in['address'] ?? '', 300) ?: null,
                'hours' => $this->s($in['hours'] ?? '', 400) ?: null,
                'website' => $this->s($in['website'] ?? '', 200) ?: null,
                'socials' => $this->lines($in['socials'] ?? '', 10, 200),
                'city' => $old['city'] ?? null,
            ],
            'meta' => [
                'title' => $this->s($in['title'] ?? '', 70) ?: (string) ($old['title'] ?? ''),
                'description' => $this->s($in['description'] ?? '', 160),
            ],
            default => throw new InvalidArgumentException("Unknown section: {$type}"),
        };
    }

    private function s(mixed $v, int $max): string
    {
        return Str::limit(trim(strip_tags((string) $v)), $max, '');
    }

    /** @param array<string,int> $fields field => max length */
    private function items(mixed $raw, array $fields, string $required): array
    {
        $out = [];
        foreach ((array) $raw as $item) {
            if (! is_array($item)) {
                continue;
            }
            $row = [];
            foreach ($fields as $f => $max) {
                $row[$f] = $this->s($item[$f] ?? '', $max);
            }
            if ($row[$required] !== '') {
                $out[] = $row;
            }
        }

        return array_slice($out, 0, 30);
    }

    /** One entry per line, blank lines dropped. @return string[] */
    private function lines(mixed $raw, int $maxItems, int $maxLen): array
    {
        $lines = preg_split('/\R+/', (string) $raw) ?: [];
        $out = [];
        foreach ($lines as $l) {
            $l = $this->s($l, $maxLen);
            if ($l !== '') {
                $out[] = $l;
            }
        }

        return array_slice(array_values(array_unique($out)), 0, $maxItems);
    }

    /** Photos can only be removed here, never added, so a form cannot point at another site's files. */
    private function gallery(array $in, array $old): array
    {
        $keep = array_map('intval', (array) ($in['images'] ?? []));

        return [
            'title' => $this->s($in['title'] ?? '', 60) ?: 'Gallery',
            'images' => array_values(array_filter(
                (array) ($old['images'] ?? []),
                fn ($i) => in_array((int) ($i['source_id'] ?? 0), $keep, true),
            )),
        ];
    }
}
