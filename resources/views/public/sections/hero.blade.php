@php
    $first = $contact['phones'][0] ?? null;
    $href = $first ? $tel($first) : (! empty($contact['emails'][0]) ? 'mailto:'.$contact['emails'][0] : '#contact');
@endphp
<section class="bg-[var(--p)] text-white">
    <div class="mx-auto max-w-5xl px-6 py-20 text-center sm:py-28">
        <h1 class="text-4xl font-bold tracking-tight sm:text-6xl">{{ $c['headline'] }}</h1>
        @if (! empty($c['subheadline']))
            <p class="mx-auto mt-5 max-w-2xl text-lg opacity-90 sm:text-xl">{{ $c['subheadline'] }}</p>
        @endif
        <a href="{{ $href }}" class="mt-8 inline-block rounded-full bg-white px-7 py-3 font-semibold text-[var(--p)] shadow transition hover:opacity-90">{{ $c['cta_label'] ?? 'Contact us' }}</a>
    </div>
</section>
