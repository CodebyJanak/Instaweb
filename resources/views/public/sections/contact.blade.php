@php
    $wa = $c['whatsapp'] ?? null;
    $waDigits = $wa ? preg_replace('/\D/', '', $wa) : '';
    // Only link WhatsApp when the number clearly includes a country code; otherwise show it as text.
    $waLink = $wa && (str_starts_with(trim($wa), '+') || strlen($waDigits) >= 11) ? 'https://wa.me/'.$waDigits : null;
@endphp
<section id="contact" class="py-16">
    <div class="mx-auto max-w-5xl px-6">
        <h2 class="text-3xl font-bold">{{ $c['title'] ?? 'Get in touch' }}</h2>
        <div class="mt-8 grid gap-5 sm:grid-cols-2">
            @if (! empty($c['phones']) || ! empty($c['emails']) || $wa)
                <div class="rounded-2xl border border-black/10 bg-white p-6">
                    <h3 class="text-sm font-semibold uppercase tracking-wide opacity-60">Contact</h3>
                    <ul class="mt-3 space-y-2">
                        @foreach ($c['phones'] ?? [] as $p)
                            <li><a class="font-medium text-[var(--p)] hover:underline" href="{{ $tel($p) }}">{{ $p }}</a></li>
                        @endforeach
                        @foreach ($c['emails'] ?? [] as $e)
                            <li><a class="font-medium text-[var(--p)] hover:underline" href="mailto:{{ $e }}">{{ $e }}</a></li>
                        @endforeach
                        @if ($wa)
                            <li>WhatsApp:
                                @if ($waLink)
                                    <a class="font-medium text-[var(--p)] hover:underline" href="{{ $waLink }}">{{ $wa }}</a>
                                @else
                                    <span class="font-medium">{{ $wa }}</span>
                                @endif
                            </li>
                        @endif
                    </ul>
                </div>
            @endif

            @if (! empty($c['address']))
                <div class="rounded-2xl border border-black/10 bg-white p-6">
                    <h3 class="text-sm font-semibold uppercase tracking-wide opacity-60">Visit us</h3>
                    <p class="mt-3">{{ $c['address'] }}</p>
                    <a class="mt-2 inline-block text-sm font-medium text-[var(--p)] hover:underline" target="_blank" rel="noopener"
                       href="https://www.google.com/maps/search/?api=1&query={{ urlencode($c['address']) }}">Open in Maps →</a>
                </div>
            @endif

            @if (! empty($c['hours']))
                <div class="rounded-2xl border border-black/10 bg-white p-6">
                    <h3 class="text-sm font-semibold uppercase tracking-wide opacity-60">Opening hours</h3>
                    <p class="mt-3 whitespace-pre-line">{{ $c['hours'] }}</p>
                </div>
            @endif

            @if (! empty($c['socials']))
                <div class="rounded-2xl border border-black/10 bg-white p-6">
                    <h3 class="text-sm font-semibold uppercase tracking-wide opacity-60">Follow</h3>
                    <ul class="mt-3 space-y-2">
                        @foreach ($c['socials'] as $s)
                            <li>
                                @if (preg_match('~^https?://~i', $s))
                                    <a class="font-medium text-[var(--p)] hover:underline" target="_blank" rel="noopener nofollow" href="{{ $s }}">{{ preg_replace('~^https?://(www\.)?~i', '', $s) }}</a>
                                @else
                                    <span class="font-medium">{{ $s }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</section>
