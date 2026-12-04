<section id="gallery" class="bg-white py-16">
    <div class="mx-auto max-w-5xl px-6">
        <h2 class="text-3xl font-bold">{{ $c['title'] ?? 'Gallery' }}</h2>
        <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach ($c['images'] as $img)
                <img src="{{ $media($img['source_id']) }}" alt="{{ $img['alt'] ?? $site->business_name }}" loading="lazy" class="aspect-square w-full rounded-xl object-cover">
            @endforeach
        </div>
    </div>
</section>
