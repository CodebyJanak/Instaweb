<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSiteRequest;
use App\Jobs\ProcessSite;
use App\Models\Site;
use App\Services\SiteIntake;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function __construct(private SiteIntake $intake)
    {
    }

    public function index(Request $request): View
    {
        $sites = Site::where('owner_token', $this->token($request))
            ->latest()
            ->get();

        return view('sites.index', ['sites' => $sites]);
    }

    public function create(): View
    {
        return view('sites.create');
    }

    public function store(StoreSiteRequest $request): RedirectResponse
    {
        $site = $this->intake->create(
            $this->token($request),
            $request->validated(),
            $request->linkList(),
            $request->input('gbp_url'),
            $request->file('files', []) ?? [],
        );

        ProcessSite::dispatch($site->id);

        return redirect()
            ->route('sites.show', $site)
            ->with('status', 'Got it. Reading your sources now.');
    }

    public function show(Request $request, Site $site): View
    {
        $this->own($request, $site);
        $site->load('sources');

        return view('sites.show', [
            'site' => $site,
            'questions' => $site->openQuestions()->orderBy('id')->get(),
            'facts' => $site->facts()->where('status', '!=', 'rejected')->with('source')->orderBy('id')->get()->groupBy('field'),
        ]);
    }

    public function status(Request $request, Site $site): JsonResponse
    {
        $this->own($request, $site);

        return response()->json([
            'status' => $site->status,
            'message' => $site->status_message,
            'open_questions' => $site->openQuestions()->count(),
            'updated_at' => $site->updated_at?->toIso8601String(),
        ]);
    }

    public function destroy(Request $request, Site $site): RedirectResponse
    {
        $this->own($request, $site);

        Storage::deleteDirectory('sites/'.$site->uuid);
        $site->delete();

        return redirect()->route('sites.index')->with('status', 'Site deleted.');
    }

    private function token(Request $request): string
    {
        return (string) $request->session()->get('owner_token');
    }

    private function own(Request $request, Site $site): void
    {
        abort_unless(hash_equals($site->owner_token, $this->token($request)), 404);
    }
}
