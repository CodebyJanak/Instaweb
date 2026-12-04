@extends('layouts.app')

@section('title', $site->business_name)

@section('content')
@php
    $steps = ['Received', 'Reading sources', 'Checking facts', 'Building site', 'Ready'];
    $stepOf = ['draft' => 0, 'resolving' => 1, 'extracting' => 1, 'needs_input' => 2, 'generating' => 3, 'ready' => 4, 'published' => 4, 'failed' => 1];
@endphp

<div
    x-data="{
        status: @js($site->status),
        message: @js($site->status_message),
        questions: 0,
        steps: @js($steps),
        stepOf: @js($stepOf),
        timer: null,
        get step() { return this.stepOf[this.status] ?? 0 },
        get done() { return ['ready', 'published', 'failed', 'needs_input'].includes(this.status) },
        async poll() {
            try {
                const r = await fetch('{{ route('sites.status', $site) }}', { headers: { Accept: 'application/json' } });
                if (!r.ok) return;
                const d = await r.json();
                this.status = d.status; this.message = d.message; this.questions = d.open_questions;
            } catch (e) {}
            if (this.done) { clearInterval(this.timer) }
        },
        init() { this.poll(); this.timer = setInterval(() => this.poll(), 2500) }
    }"
>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">{{ $site->business_name }}</h1>
            <p class="text-sm text-slate-500">{{ $site->city ?: 'City not given' }}</p>
        </div>
        <form method="POST" action="{{ route('sites.destroy', $site) }}" onsubmit="return confirm('Delete this site and its files?')">
            @csrf @method('DELETE')
            <button class="btn btn-ghost text-rose-600">Delete</button>
        </form>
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
        <p class="mt-5 text-center text-sm text-slate-600" x-text="message || 'Working...'"></p>
        <p class="mt-1 text-center text-xs text-amber-700" x-show="questions > 0" x-cloak x-text="questions + ' question(s) need your answer'"></p>
    </div>

    <div class="card mt-6">
        <h2 class="font-semibold">What you shared</h2>
        <ul class="mt-3 divide-y divide-slate-100">
            @forelse ($site->sources as $source)
                <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                    <div class="min-w-0">
                        <span class="badge bg-slate-100 text-slate-600">{{ $source->type }}</span>
                        <span class="ml-2 font-medium">{{ $source->label }}</span>
                        @if ($source->url)
                            <div class="mt-0.5 truncate text-xs text-slate-400">{{ $source->url }}</div>
                        @endif
                    </div>
                    <span class="shrink-0 text-xs text-slate-500">{{ $source->status }}</span>
                </li>
            @empty
                <li class="py-3 text-sm text-slate-500">Only the business name and city. We'll search the web for the rest.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
