<?php

namespace App\Services;

use App\Models\Question;
use App\Models\Site;
use App\Services\Extraction\FactStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Applies the user's answer to a question: confirms/rejects facts, picks the business, adds pasted text. */
class QuestionAnswerer
{
    public function __construct(private FactStore $facts)
    {
    }

    /** @param array{choice?: ?string, custom?: ?string, skip?: mixed} $in */
    public function apply(Site $site, Question $q, array $in): void
    {
        $skip = filter_var($in['skip'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $custom = trim((string) ($in['custom'] ?? ''));
        $choice = isset($in['choice']) && $in['choice'] !== '' ? (int) $in['choice'] : null;

        $canSkip = in_array($q->kind, ['missing', 'blocked'], true);
        if (($skip && ! $canSkip) || (! $skip && $choice === null && $custom === '')) {
            throw ValidationException::withMessages([
                'custom' => $canSkip ? 'Type an answer or press Skip.' : 'Pick one of the options'.($q->kind === 'conflict' ? ' or type the correct value.' : '.'),
            ]);
        }
        if ($choice !== null && ! isset(($q->options ?? [])[$choice])) {
            throw ValidationException::withMessages(['choice' => 'That option does not exist.']);
        }

        DB::transaction(function () use ($site, $q, $skip, $custom, $choice) {
            if (! $skip) {
                match ($q->kind) {
                    'candidate' => $site->update(['candidate' => $q->options[$choice]['data'] ?? ['none' => true]]),
                    'conflict' => $this->answerConflict($site, $q, $choice, $custom),
                    'missing' => $this->answerMissing($site, $q, $custom),
                    'blocked' => $this->answerBlocked($site, $q, $custom),
                    default => null,
                };
            }

            $q->update([
                'answer' => $skip ? 'skipped' : ($choice !== null ? ($q->options[$choice]['label'] ?? (string) $choice) : $custom),
                'resolved_at' => now(),
            ]);
        });
    }

    private function answerConflict(Site $site, Question $q, ?int $choice, string $custom): void
    {
        $field = (string) $q->field;
        $conflicting = $site->facts()->where('field', $field)->where('status', 'conflict')->get();

        if ($choice !== null && ($q->options[$choice]['value'] ?? null) === '__both__') {
            $conflicting->each->update(['status' => 'confirmed']);

            return;
        }

        $value = $choice !== null ? (string) $q->options[$choice]['value'] : $custom;
        $conflicting->each->update(['status' => 'rejected']);
        $this->facts->confirm($site, $field, $value);
    }

    private function answerMissing(Site $site, Question $q, string $custom): void
    {
        $field = (string) $q->field;

        if ($field === 'business_name') {
            $this->facts->confirm($site, 'business_name', $custom);
            // New identity: look the business up again.
            $site->update(['business_name' => Str::limit($custom, 150, ''), 'candidate' => null]);

            return;
        }

        if ($field === 'service') {
            foreach (preg_split('/[\r\n;]+/', $custom) ?: [] as $line) {
                if (trim($line) !== '') {
                    $this->facts->confirm($site, 'service', trim($line));
                }
            }

            return;
        }

        if ($field === 'phone') {
            // One box for contact details: anything with an @ is an email, the rest is a phone number.
            $this->facts->confirm($site, str_contains($custom, '@') ? 'email' : 'phone', $custom);

            return;
        }

        $this->facts->confirm($site, $field, $custom);
    }

    private function answerBlocked(Site $site, Question $q, string $custom): void
    {
        $sourceId = (int) substr((string) $q->field, 3);
        $label = $site->sources()->whereKey($sourceId)->value('label') ?? 'link';

        $site->sources()->create([
            'type' => 'manual',
            'label' => 'Pasted from '.$label,
            'status' => 'pending',
            'raw_text' => Str::limit($custom, (int) config('instaweb.max_source_chars'), ''),
        ]);
    }
}
