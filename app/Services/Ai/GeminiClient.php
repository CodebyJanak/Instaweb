<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Thin Gemini REST client. Key comes from .env only.
 *  - json(): structured output, validated against a response schema
 *  - text(): free text, optionally grounded with Google Search
 */
class GeminiClient
{
    public function configured(): bool
    {
        return filled(config('services.gemini.key'));
    }

    /**
     * @param  array<int,array<string,mixed>>  $parts  Gemini content parts (text / inline_data)
     * @param  array<string,mixed>  $schema  Gemini response schema (OpenAPI subset, UPPERCASE types)
     * @return array<string,mixed>
     */
    public function json(string $system, array $parts, array $schema, float $temperature = 0.1): array
    {
        $data = $this->request([
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => [['role' => 'user', 'parts' => $parts]],
            'generationConfig' => [
                'temperature' => $temperature,
                'responseMimeType' => 'application/json',
                'responseSchema' => $schema,
            ],
        ]);

        $decoded = $this->decodeJson($this->textOf($data));
        if (! is_array($decoded)) {
            throw new AiException('The AI returned something that was not valid JSON.');
        }

        return $decoded;
    }

    /**
     * @return array{text: string, sources: array<int,array{title: string, uri: string}>}
     */
    public function text(string $system, array $parts, float $temperature = 0.2, bool $grounded = false): array
    {
        $body = [
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => [['role' => 'user', 'parts' => $parts]],
            'generationConfig' => ['temperature' => $temperature],
        ];
        if ($grounded) {
            $body['tools'] = [['google_search' => (object) []]];
        }

        $data = $this->request($body);

        $sources = [];
        foreach ($data['candidates'][0]['groundingMetadata']['groundingChunks'] ?? [] as $chunk) {
            if (! empty($chunk['web']['uri'])) {
                $sources[] = ['title' => (string) ($chunk['web']['title'] ?? ''), 'uri' => (string) $chunk['web']['uri']];
            }
        }

        return ['text' => $this->textOf($data), 'sources' => $sources];
    }

    /** Public helper so callers can parse JSON that came back inside free text. */
    public function decodeJson(string $text): mixed
    {
        $text = trim($text);
        $text = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text) ?? $text;
        $decoded = json_decode($text, true);
        if ($decoded !== null) {
            return $decoded;
        }

        // Last resort: cut from the first bracket to the last matching one.
        foreach ([['[', ']'], ['{', '}']] as [$open, $close]) {
            $a = strpos($text, $open);
            $b = strrpos($text, $close);
            if ($a !== false && $b !== false && $b > $a) {
                $decoded = json_decode(substr($text, $a, $b - $a + 1), true);
                if ($decoded !== null) {
                    return $decoded;
                }
            }
        }

        return null;
    }

    /** @return array<string,mixed> */
    private function request(array $body): array
    {
        if (! $this->configured()) {
            throw new AiException('GEMINI_API_KEY is not set. Add it to .env (free key at aistudio.google.com/apikey).');
        }

        $url = rtrim(config('services.gemini.base_url'), '/').'/models/'.config('services.gemini.model').':generateContent';

        try {
            /** @var Response $res */
            $res = Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
                ->timeout(90)
                ->retry(
                    3,
                    2000,
                    fn ($e) => $e instanceof ConnectionException
                        || (method_exists($e, 'response') && $e->response && in_array($e->response->status(), [429, 500, 502, 503, 504], true)),
                    throw: false,
                )
                ->post($url, $body);
        } catch (ConnectionException $e) {
            throw new AiException('Could not reach the AI service. Please try again.');
        }

        if (! $res->successful()) {
            $msg = $res->json('error.message') ?: ('HTTP '.$res->status());
            throw new AiException('AI request failed: '.$msg);
        }

        $data = $res->json();
        if (! empty($data['promptFeedback']['blockReason'])) {
            throw new AiException('The AI refused this input ('.$data['promptFeedback']['blockReason'].').');
        }

        return is_array($data) ? $data : [];
    }

    private function textOf(array $data): string
    {
        $text = '';
        foreach ($data['candidates'][0]['content']['parts'] ?? [] as $part) {
            $text .= $part['text'] ?? '';
        }

        return $text;
    }
}
