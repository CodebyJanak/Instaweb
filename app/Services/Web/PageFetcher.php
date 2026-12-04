<?php

namespace App\Services\Web;

use App\Support\HtmlText;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Fetches a public web page and returns clean text.
 * Safe by design: http(s) only, blocks private/internal addresses (SSRF), size and time limits.
 * Sites that refuse bots (login walls, 403/429) come back as status "blocked", never as guessed content.
 */
class PageFetcher
{
    /**
     * @return array{status: string, text: ?string, error: ?string, final_url: ?string}
     *                                                                                  status: ok | blocked | failed
     */
    public function fetch(string $url, bool $social = false): array
    {
        try {
            $this->assertPublic($url);

            $res = Http::timeout((int) config('instaweb.fetch_timeout'))
                ->connectTimeout(6)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; InstaWebBot/1.0; +https://github.com/CodebyJanak/instaweb)',
                    'Accept' => 'text/html,application/xhtml+xml,text/plain;q=0.9,*/*;q=0.5',
                    'Accept-Language' => 'en',
                ])
                ->withOptions([
                    'allow_redirects' => [
                        'max' => 4,
                        'strict' => false,
                        'referer' => false,
                        'protocols' => ['http', 'https'],
                        'on_redirect' => function ($request, $response, $uri) {
                            $this->assertPublic((string) $uri);
                        },
                    ],
                ])
                ->get($url);
        } catch (\Throwable $e) {
            return $this->result('failed', null, 'Could not open this link ('.$this->short($e->getMessage()).').', null);
        }

        $final = optional($res->transferStats)->getEffectiveUri();
        $final = $final ? (string) $final : $url;

        if (in_array($res->status(), [401, 403, 429, 999], true)) {
            return $this->result('blocked', null, 'This site blocks automated reading (HTTP '.$res->status().').', $final);
        }
        if (! $res->successful()) {
            return $this->result('failed', null, 'The page returned HTTP '.$res->status().'.', $final);
        }

        $type = strtolower((string) $res->header('Content-Type'));
        if ($type !== '' && ! str_contains($type, 'html') && ! str_contains($type, 'text/plain')) {
            return $this->result('failed', null, 'This link is not a web page.', $final);
        }

        $body = substr($res->body(), 0, 2_000_000);
        $text = str_contains($type, 'text/plain') ? trim($body) : HtmlText::extract($body);
        $len = mb_strlen($text);
        $lower = mb_strtolower($text);

        $wall = str_contains($lower, 'log in to') || str_contains($lower, 'sign in to continue')
            || str_contains($lower, 'enable javascript') || str_contains($lower, 'verify you are human');

        if ($len < 120 || ($wall && $len < 700) || ($social && $len < 200)) {
            return $this->result('blocked', null, 'Nothing readable came back (login wall, JavaScript-only page, or bot protection).', $final);
        }

        return $this->result('ok', $text, null, $final);
    }

    /** Refuse anything that is not http(s) to a public IP. */
    private function assertPublic(string $url): void
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);
        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new RuntimeException('Only http(s) links are allowed');
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (! $ips) {
            throw new RuntimeException('Could not resolve '.$host);
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('Private addresses are not allowed');
            }
        }
    }

    private function result(string $status, ?string $text, ?string $error, ?string $final): array
    {
        return ['status' => $status, 'text' => $text, 'error' => $error, 'final_url' => $final];
    }

    private function short(string $s): string
    {
        return mb_substr(preg_replace('/\s+/', ' ', $s) ?? $s, 0, 120);
    }
}
