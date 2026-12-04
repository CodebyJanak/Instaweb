<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessSite;
use App\Models\Section;
use App\Models\Site;
use App\Services\Ai\AiException;
use App\Services\Generation\SiteGenerator;
use App\Services\Publisher;
use App\Services\SectionEditor;
use App\Services\SiteRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EditorController extends Controller
{
    public function __construct(
        private SiteGenerator $generator,
        private SectionEditor $editor,
        private Publisher $publisher,
        private SiteRenderer $renderer,
    ) {
    }

    public function edit(Request $request, Site $site): View|RedirectResponse
    {
        $this->authorizeOwner($request, $site);

        if (! in_array($site->status, ['ready', 'published'], true)) {
            return redirect()->route('sites.show', $site)->with('status', 'The editor opens once your website is ready.');
        }

        return view('sites.edit', [
            'site' => $site,
            'sections' => $site->sections()->get(),
            'facts' => $site->facts()->usable()->get()->keyBy('id'),
        ]);
    }

    public function preview(Request $request, Site $site): Response
    {
        $this->authorizeOwner($request, $site);

        return $this->renderer->render($site, false);
    }

    public function update(Request $request, Site $site, Section $section): RedirectResponse
    {
        $this->guard($request, $site, $section);

        $data = $request->validate([
            'content' => ['nullable', 'array'],
            'hidden' => ['nullable', 'boolean'],
        ]);

        $clean = $this->editor->clean($section->type, $data['content'] ?? [], $section->content ?? []);
        if (filter_var($data['hidden'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $clean['_hidden'] = true;
        }

        $section->update([
            'content' => $clean,
            'edited_by_user' => true,
            'version' => $section->version + 1,
        ]);

        return redirect()->route('sites.edit', $site)->with('status', 'Saved.')->with('open', $section->type);
    }

    public function regenerate(Request $request, Site $site, Section $section): RedirectResponse
    {
        $this->guard($request, $site, $section);
        abort_if($section->type === 'meta', 404);

        $data = $request->validate(['instruction' => ['nullable', 'string', 'max:300']]);
        $wasHidden = ! empty($section->content['_hidden']);

        try {
            $new = $this->generator->regenerateSection($site, $section->type, $data['instruction'] ?? null);
        } catch (AiException $e) {
            return redirect()->route('sites.edit', $site)->withErrors(['regen' => $e->getMessage()])->with('open', $section->type);
        }

        if ($new === null) {
            return redirect()->route('sites.edit', $site)
                ->withErrors(['regen' => 'There are not enough verified facts to write this section, so it was left unchanged.'])
                ->with('open', $section->type);
        }

        if ($wasHidden) {
            $new->update(['content' => $new->content + ['_hidden' => true]]);
        }

        return redirect()->route('sites.edit', $site)->with('status', 'Section regenerated from your verified facts.')->with('open', $section->type);
    }

    public function theme(Request $request, Site $site): RedirectResponse
    {
        $this->authorizeOwner($request, $site);

        $data = $request->validate(['theme' => ['required', Rule::in(array_keys(config('instaweb.themes')))]]);
        $site->update(['theme' => $data['theme']]);

        return redirect()->route('sites.edit', $site)->with('status', 'Look changed.');
    }

    public function publish(Request $request, Site $site): RedirectResponse
    {
        $this->authorizeOwner($request, $site);

        $request->merge(['slug' => Str::slug((string) $request->input('slug', '')) ?: null]);
        $data = $request->validate([
            'slug' => ['nullable', 'string', 'min:3', 'max:60', Rule::unique('sites', 'slug')->ignore($site->id)],
        ]);

        if (! in_array($site->status, ['ready', 'published'], true) || ! $site->sections()->where('type', 'hero')->exists()) {
            return back()->withErrors(['slug' => 'The website is not ready to publish yet.']);
        }

        $this->publisher->publish($site, $data['slug'] ?? null);

        return redirect()->route('sites.edit', $site)->with('status', 'Published! Your website is live.');
    }

    public function unpublish(Request $request, Site $site): RedirectResponse
    {
        $this->authorizeOwner($request, $site);
        $this->publisher->unpublish($site);

        return redirect()->route('sites.edit', $site)->with('status', 'Unpublished.');
    }

    /** Run the pipeline again after a failure (it skips work that is already done). */
    public function retry(Request $request, Site $site): RedirectResponse
    {
        $this->authorizeOwner($request, $site);

        $site->setStatus('extracting', 'Trying again...');
        ProcessSite::dispatch($site->id);

        return redirect()->route('sites.show', $site)->with('status', 'Trying again.');
    }

    private function guard(Request $request, Site $site, Section $section): void
    {
        $this->authorizeOwner($request, $site);
        abort_unless($section->site_id === $site->id, 404);
    }
}
