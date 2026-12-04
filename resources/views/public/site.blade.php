@php
    $t = config('instaweb.themes')[$site->theme] ?? config('instaweb.themes')['modern'];
    $title = $meta['title'] ?? $site->business_name;
    $desc = $meta['description'] ?? '';
    $labels = ['about' => 'About', 'services' => 'Services', 'pricing' => 'Pricing', 'gallery' => 'Gallery', 'testimonials' => 'Reviews', 'faq' => 'FAQ', 'contact' => 'Contact'];
    $tel = fn ($p) => 'tel:'.preg_replace('/[^\d+]/', '', (string) $p);
    $media = fn ($id) => $public ? route('public.media', [$site->slug, $id]) : route('sites.media', [$site, $id]);
    $contact = $sections->get('contact')?->content ?? [];
@endphp
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @if ($desc)
        <meta name="description" content="{{ $desc }}">
        <meta property="og:description" content="{{ $desc }}">
    @endif
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:type" content="website">
    @unless ($public)
        <meta name="robots" content="noindex, nofollow">
    @endunless
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family={{ strtolower($t['font']) }}:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        :root { --p: {{ $t['primary'] }}; --a: {{ $t['accent'] }}; --bg: {{ $t['bg'] }}; --ink: {{ $t['ink'] }}; }
        body { font-family: '{{ $t['font'] }}', system-ui, sans-serif; background: var(--bg); color: var(--ink); }
    </style>
</head>
<body class="antialiased">
    <header class="sticky top-0 z-20 border-b border-black/5 bg-white/85 backdrop-blur">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-6 py-3">
            <a href="#top" class="text-lg font-bold text-[var(--p)]">{{ $site->business_name }}</a>
            <nav class="hidden gap-5 text-sm font-medium sm:flex">
                @foreach ($sections as $type => $s)
                    @if (isset($labels[$type]))
                        <a href="#{{ $type }}" class="opacity-70 hover:opacity-100">{{ $labels[$type] }}</a>
                    @endif
                @endforeach
            </nav>
        </div>
    </header>

    <main id="top">
        @foreach ($sections as $type => $section)
            @includeIf('public.sections.'.$type, ['c' => $section->content])
        @endforeach
    </main>

    <footer class="border-t border-black/5 py-8 text-center text-xs opacity-60">
        © {{ now()->year }} {{ $site->business_name }} · Website built with InstaWeb
    </footer>
</body>
</html>
