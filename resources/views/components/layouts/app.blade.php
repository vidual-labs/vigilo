@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ? $title.' · ' : '' }}vigilo</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <x-theme-script />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-slate-50 text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-200">
<div class="flex min-h-full flex-col">
    <x-app.topbar />

    <main class="flex-1">
        <div class="mx-auto max-w-[1400px] px-4 py-6 sm:px-6 lg:px-8">
            <x-flash />
            {{ $slot }}
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="mx-auto flex max-w-[1400px] flex-col gap-1 px-4 py-3 text-xs text-slate-500 sm:flex-row sm:justify-between sm:gap-3 sm:px-6 lg:px-8">
            <span>vigilo — {{ __('The ads watchdog for agencies') }} · {{ __('Read-only towards ad platforms') }}</span>
            <span class="inline-flex items-center gap-2">
                <span>{{ __('Source available') }} · PolyForm Noncommercial</span>
                <span class="text-slate-300 dark:text-slate-700" aria-hidden="true">·</span>
                <span class="font-mono tabular-nums">v{{ config('vigilo.version') }}</span>
            </span>
        </div>
    </footer>
</div>
@livewireScripts
</body>
</html>
