<?php

namespace App\Services\Extraction;

use App\Models\Fact;
use App\Models\Site;
use App\Support\Text;
use Illuminate\Support\Str;

/**
 * Turns disagreement and gaps into questions for the user. Never picks silently, never fills a gap.
 */
class FactReconciler
{
    /** Two sources gave different phone/email/address/hours...: ask which is right. */
    public function detectConflicts(Site $site): void
    {
        foreach (Fact::CONFLICT_FIELDS as $field) {
            // The user already settled this field.
            if ($site->facts()->where('field', $field)->where('status', 'confirmed')->exists()) {
                continue;
            }

            $facts = $site->facts()->where('field', $field)->whereIn('status', ['auto', 'conflict'])->with('source')->get();
            $groups = $facts->groupBy(fn (Fact $f) => Text::norm($field, $f->value));
            if ($groups->count() < 2) {
                continue;
            }
            if ($site->questions()->where('kind', 'conflict')->where('field', $field)->exists()) {
                continue;
            }

            $options = $groups->map(function ($group) {
                $first = $group->first();
                $from = $group->map(fn (Fact $f) => $f->source?->label ?? 'you')->unique()->implode(', ');

                return ['label' => $first->value.'  (from '.$from.')', 'value' => $first->value];
            })->values()->all();

            if (in_array($field, ['phone', 'email', 'whatsapp'], true)) {
                $options[] = ['label' => 'Both are correct, show all of them', 'value' => '__both__'];
            }

            $site->facts()->whereIn('id', $facts->pluck('id'))->update(['status' => 'conflict']);

            $site->questions()->create([
                'kind' => 'conflict',
                'field' => $field,
                'prompt' => 'Your sources disagree on the '.Str::of($field)->replace('_', ' ').'. Which one is correct?',
                'options' => $options,
            ]);
        }
    }

    /** Essentials with zero facts become one question each (asked once, can be skipped). */
    public function askForMissing(Site $site): void
    {
        $name = $site->business_name;

        if ($name === 'Untitled business') {
            $this->ask($site, 'business_name', 'What is the business called? We could not find the name in what you shared.');
        }

        $has = fn (array $fields) => $site->facts()->whereIn('field', $fields)->whereIn('status', ['auto', 'confirmed', 'conflict'])->exists();

        if (! $has(['phone', 'email', 'whatsapp'])) {
            $this->ask($site, 'phone', "We could not find a phone number or email for {$name}. How should customers contact you?");
        }
        if (! $has(['address'])) {
            $this->ask($site, 'address', "We could not find an address for {$name}. What is it? (Skip if you are online only.)");
        }
        if (! $has(['hours'])) {
            $this->ask($site, 'hours', "We could not find opening hours for {$name}. What are they?");
        }
        if (! $has(['service', 'about'])) {
            $this->ask($site, 'service', "We could not find what {$name} offers. List your main services or products (one per line).");
        }
    }

    private function ask(Site $site, string $field, string $prompt): void
    {
        if ($site->questions()->where('kind', 'missing')->where('field', $field)->exists()) {
            return;
        }
        $site->questions()->create(['kind' => 'missing', 'field' => $field, 'prompt' => $prompt]);
    }
}
