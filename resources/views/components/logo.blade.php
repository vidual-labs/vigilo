{{--
    The vigilo logo: an eye ("vigilo" is Latin for "I keep watch") on the
    brand gradient, plus the wordmark. Like lodgely's logo it is drawn inline,
    so the wordmark takes the surrounding text colour in light and dark mode.

    Size it with `height` (any CSS length) — set inline, not with a Tailwind
    utility, so it cannot collapse when the CSS bundle is stale.
    `:wordmark="false"` renders the mark alone.
--}}
@props(['height' => '1.75rem', 'wordmark' => true])
@php($gid = 'vigilo-mark-'.\Illuminate\Support\Str::random(8))
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 text-slate-900 dark:text-slate-50']) }}>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" fill="none" aria-hidden="true"
         style="height: {{ $height }}; width: {{ $height }}; display: block; flex-shrink: 0;">
        <defs>
            <linearGradient id="{{ $gid }}" x1="2" y1="2" x2="30" y2="30" gradientUnits="userSpaceOnUse">
                <stop offset="0" stop-color="#2dd4bf"/>
                <stop offset="1" stop-color="#0f766e"/>
            </linearGradient>
        </defs>
        <rect width="32" height="32" rx="9" fill="url(#{{ $gid }})"/>
        <path d="M5.5 16c2.7-4.4 6.3-6.6 10.5-6.6S23.8 11.6 26.5 16c-2.7 4.4-6.3 6.6-10.5 6.600S8.2 20.4 5.5 16Z" stroke="#fff" stroke-width="2" stroke-linejoin="round"/>
        <circle cx="16" cy="16" r="3.4" fill="#fff"/>
    </svg>
    @if ($wordmark)
        <span style="font-size: calc({{ $height }} * 0.74); line-height: 1; font-weight: 600; letter-spacing: -0.025em;">vigilo</span>
    @endif
</span>
