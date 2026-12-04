<?php

namespace App\Services\Extraction;

use App\Models\Fact;
use App\Models\Site;
use App\Models\Source;
use App\Support\Text;
use Illuminate\Support\Str;

/** The only place facts are written, so duplicates and invalid fields are handled once. */
class FactStore
{
    /** Adds a fact unless the same normalized value already exists for that field (even a rejected one). */
    public function add(Site $site, ?Source $source, string $field, string $value, ?string $evidence = null, string $status = 'auto'): ?Fact
    {
        $field = strtolower(trim($field));
        $value = trim(preg_replace('/[ \t]+/u', ' ', $value) ?? $value);

        if (! in_array($field, Fact::FIELDS, true) || $value === '' || mb_strlen($value) > 1000) {
            return null;
        }

        $norm = Text::norm($field, $value);
        $exists = $site->facts()->where('field', $field)->get()
            ->contains(fn (Fact $f) => Text::norm($field, $f->value) === $norm);
        if ($exists) {
            return null;
        }

        return $site->facts()->create([
            'source_id' => $source?->id,
            'field' => $field,
            'value' => $value,
            'status' => $status,
            'evidence' => $evidence !== null ? Str::limit(trim($evidence), 300, '') : null,
        ]);
    }

    /** The user said this is true: reuse a matching fact (even a rejected one) or create it. */
    public function confirm(Site $site, string $field, string $value, string $evidence = 'Provided by you'): ?Fact
    {
        $norm = Text::norm($field, $value);
        $existing = $site->facts()->where('field', $field)->get()
            ->first(fn (Fact $f) => Text::norm($field, $f->value) === $norm);

        if ($existing) {
            $existing->update(['status' => 'confirmed']);

            return $existing;
        }

        return $this->add($site, null, $field, $value, $evidence, 'confirmed');
    }
}
