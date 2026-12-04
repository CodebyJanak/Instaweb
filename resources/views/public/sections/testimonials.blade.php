<section id="testimonials" class="py-16">
    <div class="mx-auto max-w-5xl px-6">
        <h2 class="text-3xl font-bold">{{ $c['title'] ?? 'What customers say' }}</h2>
        <div class="mt-8 grid gap-5 sm:grid-cols-2">
            @foreach ($c['items'] as $item)
                <figure class="rounded-2xl border border-black/10 bg-white p-6">
                    <blockquote class="leading-relaxed">“{{ $item['quote'] }}”</blockquote>
                    @if (! empty($item['author']))
                        <figcaption class="mt-3 text-sm font-medium opacity-70">— {{ $item['author'] }}</figcaption>
                    @endif
                </figure>
            @endforeach
        </div>
    </div>
</section>
