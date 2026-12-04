@extends('layouts.app')

@section('title', $site->business_name)

@section('content')
@php
    $steps = ['Received', 'Reading sources', 'Checking facts', 'Building site', 'Ready'];
    $stepOf = ['draft' => 0, 'resolving' => 1, 'extracting' => 1, 'needs_input' => 2, 'generating' => 3, 'ready' => 4, 'published' => 4, 'failed' => 1];
    $fieldLabels = [
        'business_name' => 'Business name', 'category' => 'Category', 'tagline' => 'Tagline', 'website' => 'Website',
        'phone' => 'Phone', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'address' => 'Address', 'hours' => 'Hours',
        'year_established' => 'Established', 'service' => 'Services', 'price' => 'Prices', 'social' => 'Social',
        'about' => 'About', 'review' => 'Reviews', 'faq' => 'FAQ',
    ];
    $isReady = in_array($site->status, ['ready', 'published'], true);
@endphp

<div
    x-data="{
        status: @js($site->status),
        message: @js($site->status_message),
        steps: @js($steps),
        stepOf: @js($stepOf),
        timer: null,
        get step() { return this.stepOf[this.status] ?? 0 },
        get settled() { return ['ready', 'published', 'failed', 'needs_input'].includes(this.status) },
        async poll() {
            try {
                const r = await fetch('{{ route('sites.status', $site) }}', { headers: { Accept: 'application/json' } });
                if (!r.ok) return;
                const d = await r.json();
                const changed = d.status !== this.status;
                this.status = d.status; this.message = d.message;
                if (this.settled) { clearInterval(this.timer); if (changed) location.reload(); }
            } catch (e) {}
        },
        init() { if (!this.settled) this.timer = setInterval(() => this.poll(), 2500) }
    }"
>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">{{ $site->business_name }}</h1>
            <p class="text-sm text-slate-500">{{ $site->city ?: 'City not given' }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($isReady)
                <a href="{{ route('sites.edit', $site) }}" class="btn btn-primary">Open editor</a>
                @if ($site->isPublished())
                    <a href="{{ route('public.site', $site->slug) }}" target="_blank" class="btn btn-ghost">View live site</a>
                @endif
            @endif
            @if ($site->status === 'failed')
                <form method="POST" action="{{ route('sites.retry', $site) }}">@csrf<button class="btn btn-primary">Try again</button></form>
            @endif
            <form method="POST" action="{{ route('sites.destroy', $site) }}" onsubmit="return confirm('Delete this site and its files?')">
                @csrf @method('DELETE')
                <button class="btn btn-ghost text-rose-600">Delete</button>
            </form>
        </div>
    </div>

    <div class="card mt-6">
        <ol class="grid grid-cols-5 gap-2">
            <template x-for="(s, i) in steps" :key="i">
                <li class="text-center">
                    <div
                        class="mx-auto grid h-8 w-8 place-items-center rounded-full text-xs font-bold transition"
                        :class="i < step ? 'bg-emerald-500 text-white' : (i === step ? 'bg-brand-600 text-white ring-4 ring-brand-100' : 'bg-slate-100 text-slate-400')"
                        x-text="i < step ? '✓' : i + 1"
                    ></div>
                    <div class="mt-1 text-[11px] leading-tight text-slate-500" x-text="s"></div>
                </li>
            </template>
        </ol>
        <p class="mt-5 text-center text-sm" :class="status === 'failed' ? 'text-rose-600' : 'text-slate-600'" x-text="message || 'Working...'"></p>
    </div>

    @if ($questions->isNotEmpty())
        <div class="card mt-6 border-amber-300 bg-amber-50/50">
            <h2 class="font-semibold text-amber-900">We need your help ({{ $questions->count() }})</h2>
            <p class="mt-1 text-sm text-amber-800">We never invent facts. When sources disagree or something is missing, we ask.</p>
            <div class="mt-4 space-y-4">
                @foreach ($questions as $q)
                    <form method="POST" action="{{ route('questions.answer', [$site, $q]) }}" class="rounded-xl border border-amber-200 bg-white p-4">
                        @csrf
                        <p class="text-sm font-medium">{{ $q->prompt }}</p>

                        @if (! empty($q->options))
                            <div class="mt-3 space-y-2">
                                @foreach ($q->options as $i => $opt)
                                    <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50">
                                        <input type="radio" name="choice" value="{{ $i }}" class="mt-0.5">
                                        <span>{{ $opt['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif

                        @if (in_array($q->kind, ['missing', 'blocked', 'conflict']))
                            <textarea name="custom" rows="{{ $q->kind === 'blocked' ? 4 : 2 }}" class="input mt-3" placeholder="{{ $q->kind === 'conflict' ? 'Or type the correct value' : 'Type your answer' }}"></textarea>
                        @endif

                        <div class="mt-3 flex gap-2">
                            <button type="submit" class="btn btn-primary">Save answer</button>
                            @if (in_array($q->kind, ['missing', 'blocked']))
                                <button type="submit" name="skip" value="1" class="btn btn-ghost">Skip</button>
                            @endif
                        </div>
                    </form>
                @endforeach
            </div>
            @if ($errors->any())
                <p class="mt-3 text-sm text-rose-600">{{ $errors->first() }}</p>
            @endif
        </div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card">
            <h2 class="font-semibold">What you shared</h2>
            <ul class="mt-3 divide-y divide-slate-100">
                @forelse ($site->sources as $source)
                    <li class="py-2.5 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="badge bg-slate-100 text-slate-600">{{ $source->type }}</span>
                                <span class="ml-2 font-medium">{{ $source->label }}</span>
                            </div>
                            @php
                                $cls = ['ok' => 'bg-emerald-100 text-emerald-700', 'pending' => 'bg-slate-100 text-slate-600', 'blocked' => 'bg-amber-100 text-amber-800', 'failed' => 'bg-rose-100 text-rose-700', 'skipped' => 'bg-slate-100 text-slate-600'][$source->status] ?? 'bg-slate-100 text-slate-600';
                            @endphp
                            <span class="badge {{ $cls }}">{{ $source->status }}</span>
                        </div>
                        @if ($source->url)
                            <div class="mt-0.5 truncate text-xs text-slate-400">{{ $source->url }}</div>
                        @endif
                        @if ($source->error)
                            <div class="mt-1 text-xs text-slate-500">{{ $source->error }}</div>
                        @endif
                    </li>
                @empty
                    <li class="py-3 text-sm text-slate-500">Only the business name and city. We search the web for the rest.</li>
                @endforelse
            </ul>
        </div>

        <div class="card">
            <h2 class="font-semibold">Facts we found</h2>
            <p class="mt-1 text-xs text-slate-500">Only these can appear on your website. Each one shows where it came from.</p>
            @forelse ($facts as $field => $items)
                <div class="mt-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $fieldLabels[$field] ?? $field }}</h3>
                    <ul class="mt-1 space-y-1.5">
                        @foreach ($items as $fact)
                            <li class="rounded-lg bg-slate-50 px-3 py-2 text-sm">
                                <div>{{ $fact->value }}</div>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    @if ($fact->status === 'confirmed')
                                        <span class="badge bg-emerald-100 text-emerald-700">Confirmed by you</span>
                                    @elseif ($fact->status === 'conflict')
                                        <span class="badge bg-amber-100 text-amber-800">Sources disagree</span>
                                    @else
                                        <span class="badge bg-sky-100 text-sky-700">{{ $fact->source?->label ?? 'source' }}</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="mt-3 text-sm text-slate-500">Nothing yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
