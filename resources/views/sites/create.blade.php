@extends('layouts.app')

@section('title', 'New site')

@section('content')
<div class="mx-auto max-w-2xl">
    <h1 class="text-2xl font-bold tracking-tight">Tell us about the business</h1>
    <p class="mt-1 text-sm text-slate-600">Any mix works. Give what you have, we'll read it and ask about anything we're unsure of.</p>

    <form
        method="POST"
        action="{{ route('sites.store') }}"
        enctype="multipart/form-data"
        class="mt-6 space-y-6"
        x-data="{ files: [], busy: false, pick(e) { this.files = Array.from(e.target.files).map(f => ({ name: f.name, kb: Math.round(f.size / 1024) })) } }"
        @submit="busy = true"
    >
        @csrf

        @error('business_name')
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</div>
        @enderror

        <div class="card space-y-4">
            <h2 class="font-semibold">1. The basics</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="business_name">Business name</label>
                    <input class="input" id="business_name" name="business_name" value="{{ old('business_name') }}" placeholder="e.g. Sharma Dental Clinic">
                </div>
                <div>
                    <label class="label" for="city">City</label>
                    <input class="input" id="city" name="city" value="{{ old('city') }}" placeholder="e.g. Mumbai">
                </div>
            </div>
        </div>

        <div class="card space-y-4">
            <h2 class="font-semibold">2. Links</h2>
            <div>
                <label class="label" for="gbp_url">Google Business listing</label>
                <input class="input" id="gbp_url" name="gbp_url" value="{{ old('gbp_url') }}" placeholder="Paste the Google Maps / Business link">
                @error('gbp_url')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="links">Social media or other links <span class="font-normal text-slate-400">(one per line)</span></label>
                <textarea class="input" id="links" name="links" rows="4" placeholder="instagram.com/yourbusiness&#10;facebook.com/yourbusiness&#10;yourbusiness.com">{{ old('links') }}</textarea>
                @error('links')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="card space-y-4">
            <h2 class="font-semibold">3. Files</h2>
            <label class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center transition hover:border-brand-500 hover:bg-brand-50">
                <span class="text-2xl">📎</span>
                <span class="mt-1 text-sm font-medium">Click to add PDF, price list, photos</span>
                <span class="text-xs text-slate-500">PDF, JPG, PNG, WEBP, CSV, TXT · up to {{ round(config('instaweb.max_upload_kb') / 1024) }} MB each</span>
                <input type="file" name="files[]" multiple class="hidden" accept=".pdf,.jpg,.jpeg,.png,.webp,.csv,.txt" @change="pick($event)">
            </label>
            <ul class="space-y-1" x-show="files.length" x-cloak>
                <template x-for="f in files" :key="f.name">
                    <li class="flex justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm">
                        <span x-text="f.name" class="truncate"></span>
                        <span x-text="f.kb + ' KB'" class="ml-3 shrink-0 text-slate-500"></span>
                    </li>
                </template>
            </ul>
            @error('files')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
            @foreach ($errors->get('files.*') as $messages)
                @foreach ($messages as $m)<p class="text-xs text-rose-600">{{ $m }}</p>@endforeach
            @endforeach
        </div>

        <div class="flex items-center justify-between">
            <a href="{{ route('home') }}" class="text-sm text-slate-500 hover:text-slate-700">Cancel</a>
            <button type="submit" class="btn btn-primary" :disabled="busy">
                <span x-show="!busy">Build my website →</span>
                <span x-show="busy" x-cloak>Starting...</span>
            </button>
        </div>
    </form>
</div>
@endsection
