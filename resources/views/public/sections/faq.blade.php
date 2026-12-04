<section id="faq" class="bg-white py-16">
    <div class="mx-auto max-w-3xl px-6">
        <h2 class="text-3xl font-bold">{{ $c['title'] ?? 'Frequently asked questions' }}</h2>
        <div class="mt-6 space-y-3">
            @foreach ($c['items'] as $item)
                <details class="group rounded-xl border border-black/10 px-5 py-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between font-medium">
                        {{ $item['question'] }}
                        <span class="ml-4 text-[var(--p)] transition group-open:rotate-45">+</span>
                    </summary>
                    <p class="mt-3 leading-relaxed opacity-75">{{ $item['answer'] }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
