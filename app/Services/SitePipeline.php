<?php

namespace App\Services;

use App\Models\Site;
use App\Models\Source;
use App\Services\Ai\AiException;
use App\Services\Ai\GeminiClient;
use App\Services\Extraction\FactExtractor;
use App\Services\Extraction\FactReconciler;
use App\Services\Extraction\FactStore;
use App\Services\Web\PageFetcher;
use App\Services\Web\WebSearch;
use App\Support\Text;
use Illuminate\Support\Str;

/**
 * The build pipeline. It is idempotent: it runs again after every answer the user gives and
 * only does the work that is still missing.
 *
 *   1. read every pending source (files, links, pasted text) -> facts with evidence
 *   2. identify the business (same-name businesses => ask the user)
 *   3. enrich from the web listing of the identified business
 *   4. find conflicts and gaps => questions
 *   5. no open questions => ready for generation
 */
class SitePipeline
{
    public function __construct(
        private GeminiClient $ai,
        private PageFetcher $fetcher,
        private WebSearch $search,
        private FactExtractor $extractor,
        private FactStore $facts,
        private FactReconciler $reconciler,
    ) {
    }

    public function run(Site $site): void
    {
        if (! $this->ai->configured()) {
            throw new AiException('GEMINI_API_KEY is not set. Add it to .env (free key at aistudio.google.com/apikey).');
        }

        $this->extractPending($site);
        $this->adoptName($site);

        $site->setStatus('resolving', 'Identifying your business...');
        if ($this->resolveIdentity($site) === 'ask') {
            return;
        }

        $this->enrichFromWeb($site);
        $this->adoptName($site);

        $site->setStatus('extracting', 'Checking facts...');
        $this->reconciler->detectConflicts($site);
        $this->reconciler->askForMissing($site);

        if ($site->openQuestions()->exists()) {
            $site->setStatus('needs_input', 'A few things need your confirmation. We never guess.');

            return;
        }

        // Facts are verified. The generation stage (next phase) starts from here.
        $site->setStatus('generating', 'All facts verified.');
    }

    // ---------------------------------------------------------------- 1. read sources

    private function extractPending(Site $site): void
    {
        foreach ($site->sources()->where('status', 'pending')->orderBy('id')->get() as $source) {
            $site->setStatus('extracting', 'Reading '.($source->label ?: $source->type).'...');

            try {
                match ($source->type) {
                    'file', 'manual' => $this->extractor->extract($site, $source),
                    'gbp' => $this->readGoogleLink($site, $source),
                    default => $this->readLink($site, $source),
                };
            } catch (AiException $e) {
                $source->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 300, '')]);
            }
        }
    }

    private function readLink(Site $site, Source $source): void
    {
        $r = $this->fetcher->fetch((string) $source->url, $source->type === 'social');

        if ($r['status'] === 'ok') {
            $source->update(['raw_text' => $r['text']]);
            $this->extractor->extract($site, $source);

            return;
        }

        $source->update(['status' => $r['status'], 'error' => $r['error']]);

        // Blocked social sites: ask the user for the text instead of guessing.
        if ($r['status'] === 'blocked' || $source->type === 'social') {
            $key = 'src'.$source->id;
            if (! $site->questions()->where('kind', 'blocked')->where('field', $key)->exists()) {
                $site->questions()->create([
                    'kind' => 'blocked',
                    'field' => $key,
                    'prompt' => "We could not read {$source->label} ({$source->url}). It blocks automated access. "
                        .'Paste the bio or about text and any contact details from it, or skip.',
                ]);
            }
        }
    }

    /** Google Maps pages are JavaScript-only. We only take the place name from the link itself. */
    private function readGoogleLink(Site $site, Source $source): void
    {
        $r = $this->fetcher->fetch((string) $source->url);
        $final = $r['final_url'] ?? $source->url;

        if (preg_match('~/maps/place/([^/@?]+)~', (string) $final, $m)) {
            $name = trim(str_replace('+', ' ', urldecode($m[1])));
            if ($name !== '') {
                $source->update(['status' => 'ok', 'raw_text' => 'Place name taken from the Google Maps link: '.$name, 'error' => null]);
                $this->facts->add($site, $source, 'business_name', $name, 'Google Maps link: '.$final);

                return;
            }
        }

        $source->update([
            'status' => 'skipped',
            'error' => 'Google Maps pages cannot be read directly, so the listing is looked up by name instead.',
        ]);
    }

    private function adoptName(Site $site): void
    {
        if ($site->business_name !== 'Untitled business') {
            return;
        }
        $name = $site->facts()->where('field', 'business_name')->whereIn('status', ['auto', 'confirmed'])
            ->orderBy('id')->value('value');
        if ($name) {
            $site->update(['business_name' => Str::limit($name, 150, '')]);
        }
    }

    // ---------------------------------------------------------------- 2. identify the business

    /** @return 'ask'|'done' */
    private function resolveIdentity(Site $site): string
    {
        if ($site->candidate !== null) {
            return 'done';
        }
        if ($site->business_name === 'Untitled business') {
            $site->update(['candidate' => ['none' => true]]);

            return 'done';
        }

        $all = $this->search->places($site->business_name, $site->city);
        $matches = array_values(array_filter(
            $all,
            fn (array $c) => Text::nameScore($site->business_name, $c['title']) >= 55,
        ));

        if (count($matches) === 0) {
            $site->update(['candidate' => ['none' => true]]);

            return 'done';
        }

        $pinned = $this->pin($site, $matches) ?? (count($matches) === 1 ? $matches[0] : null);
        if ($pinned) {
            $site->update(['candidate' => $pinned]);

            return 'done';
        }

        // Several businesses share this name and nothing the user gave tells them apart: ask.
        $options = array_map(fn (array $c) => [
            'label' => $c['title'].' - '.($c['address'] ?: 'address unknown').($c['category'] ? ' ('.$c['category'].')' : ''),
            'data' => $c,
        ], array_slice($matches, 0, 6));
        $options[] = ['label' => 'None of these', 'data' => ['none' => true]];

        if (! $site->questions()->where('kind', 'candidate')->exists()) {
            $site->questions()->create([
                'kind' => 'candidate',
                'field' => null,
                'prompt' => "We found several businesses called \"{$site->business_name}\". Which one is yours?",
                'options' => $options,
            ]);
        }
        $site->setStatus('needs_input', 'We found more than one business with this name. Please pick yours.');

        return 'ask';
    }

    /** Pin a candidate using what the user already gave us: website host, phone, or address. */
    private function pin(Site $site, array $candidates): ?array
    {
        $hosts = $site->sources()->where('type', 'link')->pluck('url')
            ->map(fn ($u) => preg_replace('/^www\./', '', strtolower((string) parse_url($u, PHP_URL_HOST))))
            ->filter()->all();
        $phones = $site->facts()->where('field', 'phone')->pluck('value')
            ->map(fn ($v) => Text::norm('phone', $v))->filter()->all();
        $addresses = $site->facts()->where('field', 'address')->pluck('value')->all();

        $hits = array_values(array_filter($candidates, function (array $c) use ($hosts, $phones, $addresses) {
            if (! empty($c['website'])) {
                $h = preg_replace('/^www\./', '', strtolower((string) parse_url($c['website'], PHP_URL_HOST)));
                if ($h && in_array($h, $hosts, true)) {
                    return true;
                }
            }
            if (! empty($c['phone']) && in_array(Text::norm('phone', $c['phone']), $phones, true)) {
                return true;
            }
            if (! empty($c['address'])) {
                foreach ($addresses as $a) {
                    similar_text(Text::squash($a), Text::squash($c['address']), $pct);
                    if ($pct >= 70) {
                        return true;
                    }
                }
            }

            return false;
        }));

        return count($hits) === 1 ? $hits[0] : null;
    }

    // ---------------------------------------------------------------- 3. enrich from the web

    private function enrichFromWeb(Site $site): void
    {
        $c = $site->candidate;
        if (! is_array($c) || ! empty($c['none']) || empty($c['title'])) {
            return;
        }
        if ($site->sources()->where('type', 'web')->where('label', 'Business listing')->exists()) {
            return;
        }

        $listing = $site->sources()->create([
            'type' => 'web',
            'label' => 'Business listing',
            'url' => $c['website'] ?? null,
            'status' => 'ok',
            'raw_text' => json_encode($c, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        ]);

        $evidence = $c['title'].(! empty($c['address']) ? ' - '.$c['address'] : '');
        foreach ([
            'business_name' => $c['title'] ?? null,
            'category' => $c['category'] ?? null,
            'address' => $c['address'] ?? null,
            'phone' => $c['phone'] ?? null,
            'website' => $c['website'] ?? null,
        ] as $field => $value) {
            if (is_string($value) && trim($value) !== '') {
                $this->facts->add($site, $listing, $field, $value, 'Listing: '.$evidence);
            }
        }

        // Also read the business's own website, once.
        if (! empty($c['website'])) {
            $url = preg_match('~^https?://~i', $c['website']) ? $c['website'] : 'https://'.$c['website'];
            $host = preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST)));
            $known = $site->sources()->whereIn('type', ['link', 'social'])->pluck('url')
                ->map(fn ($u) => preg_replace('/^www\./', '', strtolower((string) parse_url($u, PHP_URL_HOST))))->all();

            if ($host && ! in_array($host, $known, true)) {
                $site->sources()->create(['type' => 'link', 'label' => $host, 'url' => $url, 'status' => 'pending']);
                $this->extractPending($site);
            }
        }
    }
}
