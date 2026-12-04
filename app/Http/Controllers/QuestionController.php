<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessSite;
use App\Models\Question;
use App\Models\Site;
use App\Services\QuestionAnswerer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    public function __construct(private QuestionAnswerer $answerer)
    {
    }

    public function answer(Request $request, Site $site, Question $question): RedirectResponse
    {
        abort_unless(hash_equals($site->owner_token, (string) $request->session()->get('owner_token')), 404);
        abort_unless($question->site_id === $site->id, 404);

        if ($question->isResolved()) {
            return back();
        }

        $data = $request->validate([
            'choice' => ['nullable', 'string', 'max:10'],
            'custom' => ['nullable', 'string', 'max:5000'],
            'skip' => ['nullable', 'boolean'],
        ]);

        $this->answerer->apply($site, $question, $data);

        // Last open question answered: run the pipeline again (reads pasted text, re-checks conflicts).
        if ($site->openQuestions()->doesntExist()) {
            $site->setStatus('extracting', 'Thanks! Continuing...');
            ProcessSite::dispatch($site->id);
        }

        return back()->with('status', 'Answer saved.');
    }
}
