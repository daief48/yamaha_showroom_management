@php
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
                            <a href="{{ $href }}" target="_blank" rel="noopener" aria-label="{{ $label }}" class="flex h-10 w-10 items-center justify-center rounded-full border border-white/10 text-white/70 transition hover:border-brand-500 hover:bg-brand-500 hover:text-white"><i data-lucide="{{ $icon }}" class="h-4 w-4"></i></a>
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
