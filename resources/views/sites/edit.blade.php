@extends('layouts.app')

@section('title', 'Edit '.$site->business_name)

@section('content')
@php
    $labels = [
        'hero' => 'Top banner', 'about' => 'About', 'services' => 'Services', 'pricing' => 'Pricing', 'gallery' => 'Gallery',
        'testimonials' => 'Reviews', 'faq' => 'FAQ', 'contact' => 'Contact', 'meta' => 'Search & sharing (SEO)',
    ];
    $aiTypes = ['hero', 'about', 'services', 'faq'];
    $open = session('open');
    $previewVersion = optional($sections->max('updated_at'))->timestamp ?? 0;
    $publicUrl = $site->slug ? route('public.site', $site->slug) : null;
    $themes = config('instaweb.themes');
@endphp

<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <a href="{{ route('sites.show', $site) }}" class="text-xs text-slate-500 hover:text-slate-700">← Facts and sources</a>
        <h1 class="text-2xl font-bold tracking-tight">{{ $site->business_name }}</h1>
    </div>
    <form method="POST" action="{{ route('sites.theme', $site) }}" class="flex items-center gap-2">
        @csrf @method('PATCH')
        <label class="text-sm text-slate-600" for="theme">Look</label>
        <select id="theme" name="theme" class="input !w-auto" onchange="this.form.submit()">
            @foreach ($themes as $key => $th)
                <option value="{{ $key }}" @selected($site->theme === $key)>{{ $th['label'] }}</option>
            @endforeach
        </select>
    </form>
</div>

@if ($errors->any())
    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>
@endif

<div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
    {{-- LEFT: publish + sections --}}
    <div class="space-y-4">
        <div class="card">
            @if ($site->isPublished())
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <span class="badge bg-emerald-600 text-white">Live</span>
                        <a href="{{ $publicUrl }}" target="_blank" class="mt-2 block truncate text-sm font-medium text-brand-600 hover:underline">{{ $publicUrl }}</a>
                    </div>
                    <div class="flex shrink-0 gap-2" x-data="{ copied: false }">
                        <button type="button" class="btn btn-ghost" @click="navigator.clipboard.writeText('{{ $publicUrl }}'); copied = true; setTimeout(() => copied = false, 1500)" x-text="copied ? 'Copied' : 'Copy link'"></button>
                        <form method="POST" action="{{ route('sites.unpublish', $site) }}">@csrf<button class="btn btn-ghost">Unpublish</button></form>
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">Edits you save appear on the live site right away.</p>
            @else
                <h2 class="font-semibold">Publish</h2>
                <p class="mt-1 text-sm text-slate-600">Choose the address of your website, then publish. Nothing is public until you do.</p>
                <form method="POST" action="{{ route('sites.publish', $site) }}" class="mt-3 flex flex-wrap items-center gap-2" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    <div class="flex min-w-0 flex-1 items-center rounded-xl border border-slate-300 bg-white px-3 text-sm">
                        <span class="shrink-0 text-slate-400">{{ url('/s') }}/</span>
                        <input name="slug" value="{{ old('slug', $site->slug) }}" placeholder="auto" class="min-w-0 flex-1 border-0 bg-transparent px-1 py-2.5 focus:outline-none focus:ring-0">
                    </div>
                    <button class="btn btn-primary" :disabled="busy">Publish</button>
                </form>
            @endif
        </div>

        @foreach ($sections as $section)
            @php
                $c = $section->content ?? [];
                $isOpen = $open === $section->type;
                $basedOn = collect($c['fact_ids'] ?? [])->map(fn ($id) => $facts->get($id))->filter();
            @endphp
            <div class="card !p-0" id="section-{{ $section->type }}" x-data="{ open: {{ $isOpen ? 'true' : 'false' }} }">
                <button type="button" class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left" @click="open = !open">
                    <span class="flex items-center gap-2">
                        <span class="font-semibold">{{ $labels[$section->type] ?? $section->type }}</span>
                        @if (! empty($c['_hidden']))<span class="badge bg-slate-100 text-slate-600">Hidden</span>@endif
                        @if ($section->edited_by_user)<span class="badge bg-amber-100 text-amber-800">Edited by you</span>@endif
                    </span>
                    <span class="text-slate-400 transition" :class="open && 'rotate-180'">▾</span>
                </button>

                <div x-show="open" x-cloak class="border-t border-slate-100 px-5 py-4">
                    <form method="POST" action="{{ route('sections.update', [$site, $section]) }}" class="space-y-4" x-data="{ busy: false }" @submit="busy = true">
                        @csrf @method('PUT')
                        @include('sites.editor.'.$section->type, ['c' => $c, 'site' => $site])

                        @if ($section->type !== 'meta')
                            <label class="flex items-center gap-2 text-sm text-slate-600">
                                <input type="hidden" name="hidden" value="0">
                                <input type="checkbox" name="hidden" value="1" @checked(! empty($c['_hidden']))>
                                Hide this section on the website
                            </label>
                        @endif

                        <button class="btn btn-primary" :disabled="busy">Save changes</button>
                    </form>

                    @if ($basedOn->isNotEmpty())
                        <details class="mt-4 text-xs text-slate-500">
                            <summary class="cursor-pointer">Based on {{ $basedOn->count() }} verified fact(s)</summary>
                            <ul class="mt-2 list-inside list-disc space-y-0.5">
                                @foreach ($basedOn as $f)<li>{{ \Illuminate\Support\Str::limit($f->value, 90) }}</li>@endforeach
                            </ul>
                        </details>
                    @endif

                    @if ($section->type !== 'meta')
                        <form method="POST" action="{{ route('sections.regenerate', [$site, $section]) }}" class="mt-4 border-t border-slate-100 pt-4" x-data="{ busy: false }" @submit="busy = true">
                            @csrf
                            @if (in_array($section->type, $aiTypes))
                                <label class="label">Regenerate this section <span class="font-normal text-slate-400">(optional tone hint, e.g. "more formal" or "shorter")</span></label>
                                <div class="flex gap-2">
                                    <input name="instruction" class="input" maxlength="300" placeholder="Make it shorter and friendlier">
                                    <button class="btn btn-ghost shrink-0" :disabled="busy"><span x-show="!busy">Regenerate</span><span x-show="busy" x-cloak>Writing...</span></button>
                                </div>
                                @if ($section->edited_by_user)
                                    <p class="mt-1 text-xs text-amber-700">This replaces your edits in this section.</p>
                                @endif
                            @else
                                <p class="mb-2 text-xs text-slate-500">This section is copied from your verified facts, not written by AI.</p>
                                <button class="btn btn-ghost" :disabled="busy">Rebuild from facts</button>
                            @endif
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- RIGHT: live preview --}}
    <div class="lg:sticky lg:top-20 lg:self-start" x-data="{ mobile: false }">
        <div class="mb-2 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-600">Preview</h2>
            <div class="flex gap-1 rounded-lg bg-slate-100 p-0.5 text-xs">
                <button type="button" class="rounded-md px-3 py-1" :class="!mobile ? 'bg-white shadow-sm' : ''" @click="mobile = false">Desktop</button>
                <button type="button" class="rounded-md px-3 py-1" :class="mobile ? 'bg-white shadow-sm' : ''" @click="mobile = true">Phone</button>
            </div>
        </div>
        <div class="flex justify-center rounded-2xl border border-slate-200 bg-slate-100 p-3">
            <iframe
                src="{{ route('sites.preview', $site) }}?v={{ $previewVersion }}"
                title="Website preview"
                class="h-[75vh] rounded-xl bg-white shadow transition-all"
                :class="mobile ? 'w-[390px] max-w-full' : 'w-full'"
            ></iframe>
        </div>
    </div>
</div>
@endsection
