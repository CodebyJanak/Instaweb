<section id="services" class="bg-white py-16">
    <div class="mx-auto max-w-5xl px-6">
        <h2 class="text-3xl font-bold">{{ $c['title'] ?? 'Our services' }}</h2>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($c['items'] as $item)
                <div class="rounded-2xl border border-black/10 p-6">
                    <div class="mb-3 h-1.5 w-10 rounded-full bg-[var(--a)]"></div>
                    <h3 class="text-lg font-semibold">{{ $item['name'] }}</h3>
                    @if (! empty($item['description']))
                        <p class="mt-2 text-sm leading-relaxed opacity-75">{{ $item['description'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
