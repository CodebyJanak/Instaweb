<?php

namespace App\Services;

use App\Models\Section;
use App\Models\Site;
use Illuminate\Http\Response;

/** Renders a site from its saved sections. Same output for the private preview and the public URL. */
class SiteRenderer
{
    public function render(Site $site, bool $public): Response
    {
        $all = $site->sections()->get()->keyBy('type');
        $meta = $all->get('meta')?->content ?? [];

        $sections = $all->except(['meta'])
            ->filter(fn (Section $s) => empty($s->content['_hidden']) && $this->hasContent($s))
            ->sortBy('position');

        return response()
            ->view('public.site', [
                'site' => $site,
                'meta' => $meta,
                'sections' => $sections,
                'public' => $public,
            ])
            ->header('X-Robots-Tag', $public ? 'all' : 'noindex, nofollow');
    }

    private function hasContent(Section $s): bool
    {
        $c = $s->content ?? [];

        return match ($s->type) {
            'hero' => ! empty($c['headline']),
            'about' => ! empty($c['body']),
            'services', 'pricing', 'testimonials', 'faq' => ! empty($c['items']),
            'gallery' => ! empty($c['images']),
            'contact' => ! empty($c['phones']) || ! empty($c['emails']) || ! empty($c['whatsapp'])
                || ! empty($c['address']) || ! empty($c['hours']) || ! empty($c['socials']),
            default => false,
        };
    }
}
