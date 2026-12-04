<section id="about" class="py-16">
    <div class="mx-auto max-w-3xl px-6">
        <h2 class="text-3xl font-bold">{{ $c['title'] ?? 'About us' }}</h2>
        <div class="mt-4 space-y-4 text-lg leading-relaxed opacity-80">
            @foreach (preg_split('/\R{2,}/', trim($c['body'])) as $para)
                <p>{{ $para }}</p>
            @endforeach
        </div>
    </div>
</section>
