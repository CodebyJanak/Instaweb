<section id="pricing" class="py-16">
    <div class="mx-auto max-w-3xl px-6">
        <h2 class="text-3xl font-bold">{{ $c['title'] ?? 'Pricing' }}</h2>
        <ul class="mt-6 divide-y divide-black/10 rounded-2xl border border-black/10 bg-white">
            @foreach ($c['items'] as $item)
                <li class="flex items-baseline justify-between gap-4 px-5 py-4">
                    <span class="font-medium">{{ $item['name'] }}</span>
                    @if (! empty($item['price']))
                        <span class="shrink-0 font-semibold text-[var(--p)]">{{ $item['price'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
