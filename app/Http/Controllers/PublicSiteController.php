<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\Source;
use App\Services\SiteRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The public face of a published site, plus the photos it is allowed to show. */
class PublicSiteController extends Controller
{
    public function __construct(private SiteRenderer $renderer)
    {
    }

    public function show(string $slug): Response
    {
        return $this->renderer->render($this->published($slug), true);
    }

    /** Public photos: only images that are part of the published gallery (other uploads stay private). */
    public function media(string $slug, Source $source): StreamedResponse
    {
        $site = $this->published($slug);

        $gallery = $site->sections()->where('type', 'gallery')->first();
        $allowed = collect($gallery?->content['images'] ?? [])->pluck('source_id')->map(fn ($i) => (int) $i)->all();
        abort_unless(in_array($source->id, $allowed, true), 404);

        return $this->stream($site, $source);
    }

    /** The owner's own preview can show any of their uploaded images. */
    public function ownerMedia(Request $request, Site $site, Source $source): StreamedResponse
    {
        $this->authorizeOwner($request, $site);

        return $this->stream($site, $source);
    }

    private function published(string $slug): Site
    {
        return Site::where('slug', $slug)->where('status', 'published')->firstOrFail();
    }

    private function stream(Site $site, Source $source): StreamedResponse
    {
        abort_unless(
            $source->site_id === $site->id
            && $source->type === 'file'
            && $source->file_path
            && str_starts_with((string) $source->mime, 'image/')
            && Storage::exists($source->file_path),
            404,
        );

        return Storage::response($source->file_path, null, [
            'Content-Type' => $source->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
