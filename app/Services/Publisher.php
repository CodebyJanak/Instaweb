<?php

namespace App\Services;

use App\Models\Site;
use Illuminate\Support\Str;

class Publisher
{
    public function publish(Site $site, ?string $slug): void
    {
        $site->update([
            'slug' => $slug ?: ($site->slug ?: $this->makeSlug($site)),
            'status' => 'published',
            'status_message' => 'Live',
            'published_at' => $site->published_at ?? now(),
        ]);
    }

    public function unpublish(Site $site): void
    {
        // The slug is kept so the same address comes back when republished.
        $site->update(['status' => 'ready', 'status_message' => 'Unpublished. Not visible to the public.']);
    }

    private function makeSlug(Site $site): string
    {
        $base = Str::slug($site->business_name.' '.$site->city) ?: 'site';
        $slug = $base;

        while (Site::where('slug', $slug)->where('id', '!=', $site->id)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(4));
        }

        return $slug;
    }
}
