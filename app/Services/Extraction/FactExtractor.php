<?php

namespace App\Services\Extraction;

use App\Models\Fact;
use App\Models\Site;
use App\Models\Source;
use App\Services\Ai\GeminiClient;
use App\Support\Text;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Reads one source (web text, pasted text, CSV/TXT, PDF, image) and stores the facts in it.
 *
 * Anti-invention guards:
 *  1. The model may only return facts with a verbatim evidence quote.
 *  2. For text sources we check the quote (and phones/emails) really appear in the source; otherwise the fact is dropped.
 *  3. If the material is about a different business, nothing is stored.
 */
class FactExtractor
{
    public function __construct(private GeminiClient $ai, private FactStore $store)
    {
    }

    /** @return int number of facts stored */
    public function extract(Site $site, Source $source): int
    {
        $parts = $this->parts($site, $source);
        if ($parts === null) {
            $source->update(['status' => 'skipped', 'error' => 'This file type or content could not be read.']);

            return 0;
        }

        $result = $this->ai->json($this->system($site), $parts, $this->schema());

        if (! empty($result['other_business'])) {
            $source->update(['status' => 'skipped', 'error' => 'This looks like a different business, so it was not used.']);

            return 0;
        }

        $text = $source->raw_text;
        $stored = 0;

        foreach ($result['facts'] ?? [] as $f) {
            if (! is_array($f)) {
                continue;
            }
            $field = is_string($f['field'] ?? null) ? $f['field'] : '';
            $value = is_string($f['value'] ?? null) ? trim($f['value']) : '';
            $evidence = is_string($f['evidence'] ?? null) ? trim($f['evidence']) : '';

            if ($field === '' || $value === '' || $evidence === '') {
                continue;
            }
            if ($text !== null && ! $this->isGrounded($field, $value, $evidence, $text)) {
                continue;
            }
            if ($this->store->add($site, $source, $field, $value, $evidence)) {
                $stored++;
            }
        }

        $source->update([
            'status' => 'ok',
            'error' => $stored > 0 ? null : 'Nothing usable was found in this source.',
        ]);

        return $stored;
    }

    private function isGrounded(string $field, string $value, string $evidence, string $text): bool
    {
        if (in_array($field, ['phone', 'whatsapp'], true)) {
            $d = substr(Text::digits($value), -10);

            return strlen($d) >= 7 && str_contains(Text::digits($text), $d);
        }
        if ($field === 'email') {
            return stripos($text, $value) !== false;
        }

        return Text::contains($text, $evidence) || Text::contains($text, $value);
    }

    /** @return array<int,array<string,mixed>>|null */
    private function parts(Site $site, Source $source): ?array
    {
        $intro = 'Extract business facts from the material below. Source label: '.($source->label ?: $source->type).'.';

        if ($source->type === 'file') {
            if (! $source->file_path || ! Storage::exists($source->file_path)) {
                return null;
            }
            $mime = (string) $source->mime;

            if ($mime === 'application/pdf' || str_starts_with($mime, 'image/')) {
                $bytes = Storage::get($source->file_path);

                return [
                    ['text' => $intro.' The material is the attached '.($mime === 'application/pdf' ? 'PDF' : 'image').'.'],
                    ['inline_data' => ['mime_type' => $mime, 'data' => base64_encode($bytes)]],
                ];
            }

            // CSV / TXT: read as text and keep it so facts can be verified against it.
            $raw = mb_substr((string) Storage::get($source->file_path), 0, (int) config('instaweb.max_source_chars'));
            $raw = mb_check_encoding($raw, 'UTF-8') ? $raw : mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
            if (trim($raw) === '') {
                return null;
            }
            $source->update(['raw_text' => $raw]);
        }

        $raw = (string) $source->raw_text;
        if (trim($raw) === '') {
            return null;
        }

        return [['text' => $intro."\n\n---\n".Str::limit($raw, (int) config('instaweb.max_source_chars'), '')]];
    }

    private function system(Site $site): string
    {
        $fields = implode(', ', Fact::FIELDS);
        $target = $site->business_name !== 'Untitled business'
            ? "The target business is \"{$site->business_name}\"".($site->city ? " in {$site->city}" : '').'.'
            : 'The target business name is not known yet.';

        return <<<TXT
You extract facts about ONE business so a website can be written from them.

Hard rules:
1. Extract ONLY what the material explicitly states. Never infer, guess, round, translate prices, or add outside knowledge.
2. Every fact needs "evidence": a short EXACT quote (max 200 characters) copied from the material (for images, the text as visible).
3. If something is unclear or ambiguous, leave it out.
4. Allowed fields: {$fields}.
5. Value format: service = one service name; price = "Item - amount" exactly as written; hours = as written; phone/email exactly as written; about = one factual sentence or short paragraph from the material; social = a profile URL or handle shown in the material.
6. {$target} If the material is clearly about a DIFFERENT business, set other_business to true and return no facts.
7. Do not copy marketing fluff as facts. Facts only.
TXT;
    }

    /** @return array<string,mixed> */
    private function schema(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'other_business' => ['type' => 'BOOLEAN'],
                'facts' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'field' => ['type' => 'STRING', 'enum' => Fact::FIELDS],
                            'value' => ['type' => 'STRING'],
                            'evidence' => ['type' => 'STRING'],
                        ],
                        'required' => ['field', 'value', 'evidence'],
                    ],
                ],
            ],
            'required' => ['other_business', 'facts'],
        ];
    }
}
