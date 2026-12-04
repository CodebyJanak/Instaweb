<?php

namespace App\Services\Web;

use App\Services\Ai\GeminiClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Finds real businesses matching a name + city, so we can tell "several businesses with the same name" apart.
 * Provider order: Serper (Google Maps listings) -> Gemini with Google Search grounding -> nothing.
 */
class WebSearch
{
    public function __construct(private GeminiClient $gemini)
    {
    }

    /**
     * @return array<int,array{title: string, address: ?string, phone: ?string, website: ?string, category: ?string, provider: string}>
     */
    public function places(string $name, ?string $city): array
    {
        try {
            if (filled(config('services.serper.key'))) {
                return $this->serperPlaces(trim($name.' '.$city));
            }
            if ($this->gemini->configured()) {
                return $this->groundedPlaces($name, $city);
            }
        } catch (\Throwable $e) {
            Log::warning('Place search failed: '.$e->getMessage());
        }

        return [];
    }

    private function serperPlaces(string $query): array
    {
        $res = Http::withHeaders(['X-API-KEY' => config('services.serper.key')])
            ->timeout(15)
            ->post('https://google.serper.dev/places', ['q' => $query, 'num' => 8]);

        if (! $res->successful()) {
            return [];
        }

        $out = [];
        foreach ($res->json('places', []) as $p) {
            if (empty($p['title'])) {
                continue;
            }
            $out[] = [
                'title' => (string) $p['title'],
                'address' => $p['address'] ?? null,
                'phone' => $p['phoneNumber'] ?? null,
                'website' => $p['website'] ?? null,
                'category' => $p['category'] ?? null,
                'provider' => 'serper',
            ];
        }

        return $out;
    }

    private function groundedPlaces(string $name, ?string $city): array
    {
        $where = $city ? "in or near {$city}" : 'anywhere';
        $prompt = "List up to 5 DISTINCT real businesses named like \"{$name}\" {$where}. "
            .'Return ONLY a JSON array of objects with keys title, address, phone, website, category. '
            .'Use null for anything you cannot find in search results. Never guess or invent a value. '
            .'If you find no real match return [].';

        $res = $this->gemini->text(
            'You are a careful business directory researcher. Only report what search results show.',
            [['text' => $prompt]],
            0.0,
            true,
        );

        $list = $this->gemini->decodeJson($res['text']);
        if (! is_array($list)) {
            return [];
        }

        $out = [];
        foreach ($list as $p) {
            if (! is_array($p) || empty($p['title']) || ! is_string($p['title'])) {
                continue;
            }
            $str = fn ($k) => isset($p[$k]) && is_string($p[$k]) && trim($p[$k]) !== '' ? trim($p[$k]) : null;
            $out[] = [
                'title' => trim($p['title']),
                'address' => $str('address'),
                'phone' => $str('phone'),
                'website' => $str('website'),
                'category' => $str('category'),
                'provider' => 'gemini-grounded',
            ];
        }

        return array_slice($out, 0, 5);
    }
}
