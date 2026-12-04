@php
    $map = [
        'draft' => ['Queued', 'bg-slate-100 text-slate-700'],
        'resolving' => ['Identifying business', 'bg-sky-100 text-sky-700'],
        'extracting' => ['Reading sources', 'bg-sky-100 text-sky-700'],
        'needs_input' => ['Needs your input', 'bg-amber-100 text-amber-800'],
        'generating' => ['Building site', 'bg-violet-100 text-violet-700'],
        'ready' => ['Ready to edit', 'bg-emerald-100 text-emerald-700'],
        'published' => ['Published', 'bg-emerald-600 text-white'],
        'failed' => ['Failed', 'bg-rose-100 text-rose-700'],
    ];
    [$label, $classes] = $map[$status] ?? [$status, 'bg-slate-100 text-slate-700'];
@endphp
<span class="badge {{ $classes }}">{{ $label }}</span>
