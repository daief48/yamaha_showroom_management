@php
    // Brand logos are inline SVG, not lucide icons: lucide removed facebook/instagram/
    // youtube/twitter (trademark reasons), so <i data-lucide="facebook"> rendered blank.
    $socialSvg = [
        'facebook' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="h-4 w-4"><path d="M22 12a10 10 0 1 0-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.77-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0 0 22 12Z"/></svg>',
        'instagram' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="h-4 w-4"><path d="M12 2c2.72 0 3.06.01 4.12.06 1.07.05 1.8.22 2.43.47.66.25 1.22.6 1.77 1.15.55.55.9 1.11 1.15 1.77.25.63.42 1.36.47 2.43.05 1.07.06 1.4.06 4.12s-.01 3.06-.06 4.12c-.05 1.07-.22 1.8-.47 2.43-.25.66-.6 1.22-1.15 1.77-.55.55-1.11.9-1.77 1.15-.63.25-1.36.42-2.43.47-1.07.05-1.4.06-4.12.06s-3.06-.01-4.12-.06c-1.07-.05-1.8-.22-2.43-.47a4.9 4.9 0 0 1-1.77-1.15 4.9 4.9 0 0 1-1.15-1.77c-.25-.63-.42-1.36-.47-2.43C2.01 15.06 2 14.72 2 12s.01-3.06.06-4.12c.05-1.07.22-1.8.47-2.43.25-.66.6-1.22 1.15-1.77A4.9 4.9 0 0 1 5.45 2.53c.63-.25 1.36-.42 2.43-.47C8.94 2.01 9.28 2 12 2Zm0 1.8c-2.67 0-2.99.01-4.04.06-.98.04-1.51.21-1.86.35-.47.18-.8.4-1.15.75-.35.35-.57.68-.75 1.15-.14.35-.31.88-.35 1.86-.05 1.05-.06 1.37-.06 4.04s.01 2.99.06 4.04c.04.98.21 1.51.35 1.86.18.47.4.8.75 1.15.35.35.68.57 1.15.75.35.14.88.31 1.86.35 1.05.05 1.37.06 4.04.06s2.99-.01 4.04-.06c.98-.04 1.51-.21 1.86-.35.47-.18.8-.4 1.15-.75.35-.35.57-.68.75-1.15.14-.35.31-.88.35-1.86.05-1.05.06-1.37.06-4.04s-.01-2.99-.06-4.04c-.04-.98-.21-1.51-.35-1.86a3.1 3.1 0 0 0-.75-1.15 3.1 3.1 0 0 0-1.15-.75c-.35-.14-.88-.31-1.86-.35-1.05-.05-1.37-.06-4.04-.06Zm0 3.07a5.13 5.13 0 1 1 0 10.26 5.13 5.13 0 0 1 0-10.26Zm0 1.8a3.33 3.33 0 1 0 0 6.66 3.33 3.33 0 0 0 0-6.66Zm5.34-3.2a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4Z"/></svg>',
        'youtube' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="h-4 w-4"><path d="M21.58 7.19a2.5 2.5 0 0 0-1.76-1.77C18.25 5 12 5 12 5s-6.25 0-7.82.42A2.5 2.5 0 0 0 2.42 7.2 26 26 0 0 0 2 12a26 26 0 0 0 .42 4.81 2.5 2.5 0 0 0 1.76 1.77C5.75 19 12 19 12 19s6.25 0 7.82-.42a2.5 2.5 0 0 0 1.76-1.77A26 26 0 0 0 22 12a26 26 0 0 0-.42-4.81ZM10 15V9l5.2 3-5.2 3Z"/></svg>',
        'twitter' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="h-4 w-4"><path d="M17.53 3h3.06l-6.69 7.64L21.75 21h-6.16l-4.82-6.3L5.25 21H2.19l7.15-8.17L2.25 3h6.32l4.36 5.76L17.53 3Zm-1.07 16.17h1.7L7.62 4.74H5.8l10.66 14.43Z"/></svg>',
    ];
    $social = [
        ['facebook', setting('facebook_url'), 'Facebook'],
        ['instagram', setting('instagram_url'), 'Instagram'],
        ['youtube', setting('youtube_url'), 'YouTube'],
        ['twitter', setting('twitter_url'), 'X / Twitter'],
    ];
    $phone = setting('showroom_phone', setting('phone', '+880 1700-000000'));
    $email = setting('showroom_email', setting('email', 'hello@apexmotors.test'));
    $address = setting('showroom_address', setting('address', '123 Speedway Avenue, Tejgaon, Dhaka 1208'));
    $hours = setting('opening_hours', 'Sat – Thu · 10:00 AM – 8:00 PM');
@endphp
<footer class="relative mt-32 overflow-hidden border-t border-white/8 bg-ink-900">
    <div class="pointer-events-none absolute -bottom-24 left-1/2 -translate-x-1/2 select-none whitespace-nowrap font-display text-[22vw] font-bold uppercase leading-none tracking-tighter text-white/[0.025]" aria-hidden="true">{{ strtoupper(explode(' ', setting('site_name', 'Apex Motors'))[0]) }}</div>
    <div class="container-x relative py-20">
        <div class="grid gap-14 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <a href="{{ url('/') }}" class="text-white">@include('partials.logo')</a>
                <p class="mt-6 max-w-sm text-sm leading-relaxed text-muted">{{ setting('site_tagline', 'Premium superbikes, genuine parts and race-grade service under one roof. Built for riders who refuse to settle.') }}</p>
                <div class="mt-8 flex gap-2">
                    @foreach ($social as [$icon, $href, $label])
                        @if ($href)
                            <a href="{{ $href }}" target="_blank" rel="noopener" aria-label="{{ $label }}" class="flex h-10 w-10 items-center justify-center rounded-full border border-white/10 text-white/70 transition hover:border-brand-500 hover:bg-brand-500 hover:text-white">{!! $socialSvg[$icon] ?? '' !!}</a>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-2 gap-10 sm:grid-cols-3 lg:col-span-8">
                <div>
                    <h3 class="mb-5 text-xs font-semibold uppercase tracking-[0.25em] text-white">Showroom</h3>
                    <ul class="space-y-3 text-sm text-muted">
                        <li><a class="transition hover:text-white" href="{{ url('/bikes') }}">All bikes</a></li>
                        <li><a class="transition hover:text-white" href="{{ url('/compare') }}">Compare</a></li>
                        <li><a class="transition hover:text-white" href="{{ url('/test-ride') }}">Test ride</a></li>
                        <li><a class="transition hover:text-white" href="{{ url('/wishlist') }}">Wishlist</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="mb-5 text-xs font-semibold uppercase tracking-[0.25em] text-white">Shop &amp; Service</h3>
                    <ul class="space-y-3 text-sm text-muted">
                        <li><a class="transition hover:text-white" href="{{ url('/parts') }}">Spare parts</a></li>
                        <li><a class="transition hover:text-white" href="{{ url('/orders/track') }}">Track order</a></li>
                        <li><a class="transition hover:text-white" href="{{ url('/service/packages') }}">Service packages</a></li>
                        <li><a class="transition hover:text-white" href="{{ url('/service/book') }}">Book a service</a></li>
                    </ul>
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <h3 class="mb-5 text-xs font-semibold uppercase tracking-[0.25em] text-white">Visit us</h3>
                    <ul class="space-y-3 text-sm text-muted">
                        <li class="flex gap-3"><i data-lucide="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-brand-500"></i><span>{{ $address }}</span></li>
                        <li class="flex gap-3"><i data-lucide="phone" class="mt-0.5 h-4 w-4 shrink-0 text-brand-500"></i><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="hover:text-white">{{ $phone }}</a></li>
                        <li class="flex gap-3"><i data-lucide="mail" class="mt-0.5 h-4 w-4 shrink-0 text-brand-500"></i><a href="mailto:{{ $email }}" class="break-all hover:text-white">{{ $email }}</a></li>
                        <li class="flex gap-3"><i data-lucide="clock" class="mt-0.5 h-4 w-4 shrink-0 text-brand-500"></i><span>{{ $hours }}</span></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="hairline mt-16"></div>
        <div class="mt-8 flex flex-col items-center justify-between gap-4 text-xs text-muted sm:flex-row">
            <p>© {{ date('Y') }} {{ setting('site_name', 'Apex Motors') }}. All rights reserved.</p>
            <div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2">
                <a href="{{ url('/about') }}" class="hover:text-white">About</a>
                <a href="{{ url('/faq') }}" class="hover:text-white">FAQ</a>
                <a href="{{ url('/contact') }}" class="hover:text-white">Contact</a>
                <a href="{{ url('/terms') }}" class="hover:text-white">Terms</a>
                <a href="{{ url('/privacy') }}" class="hover:text-white">Privacy</a>
                <span class="flex items-center gap-2 text-white/50"><i data-lucide="shield-check" class="h-3.5 w-3.5"></i> Secure payments · bKash · Nagad · COD</span>
            </div>
        </div>
    </div>
</footer>
