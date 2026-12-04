@extends('layouts.app')

@section('title', 'Home')

@section('content')
<section class="mx-auto max-w-3xl py-12 text-center">
    <span class="badge bg-brand-50 text-brand-700">AI website builder · no invented facts</span>
    <h1 class="mt-4 text-4xl font-bold tracking-tight sm:text-5xl">
        Share what you have.<br>
        <span class="text-brand-600">We build your website.</span>
    </h1>
    <p class="mx-auto mt-4 max-w-xl text-slate-600">
        Drop in your business name, social links, Google listing, or files. InstaWeb reads them,
        checks facts, asks you when unsure, and gives you a site you can edit and publish.
    </p>
    <div class="mt-8 flex justify-center gap-3">
        <a href="/create" class="btn btn-primary">Build my website →</a>
    </div>
</section>

<section class="mt-8 grid gap-4 sm:grid-cols-3">
    <div class="card"><div class="text-2xl">🔎</div><h3 class="mt-2 font-semibold">Reads everything</h3><p class="mt-1 text-sm text-slate-600">PDFs, price lists, photos, links and the web.</p></div>
    <div class="card"><div class="text-2xl">✅</div><h3 class="mt-2 font-semibold">Never invents</h3><p class="mt-1 text-sm text-slate-600">Every fact has a source. Conflicts and gaps become questions.</p></div>
    <div class="card"><div class="text-2xl">🚀</div><h3 class="mt-2 font-semibold">Edit and publish</h3><p class="mt-1 text-sm text-slate-600">Regenerate any section, then go live on a public URL.</p></div>
</section>
@endsection
