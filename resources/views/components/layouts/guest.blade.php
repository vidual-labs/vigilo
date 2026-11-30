@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ? $title.' · ' : '' }}vigilo</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <x-theme-script />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-50 text-slate-800 antialiased dark:bg-slate-950 dark:text-slate-200">
<div class="flex min-h-full items-center justify-center px-4 py-10">
    <div class="w-full max-w-sm">
        <div class="mb-8 text-center">
            <x-logo height="2.5rem" class="justify-center" />
            <p class="mt-4 text-sm text-slate-500 dark:text-slate-400">{{ __('The ads watchdog for agencies') }}</p>
        </div>
        <x-flash />
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/50 dark:border-slate-700/50 dark:bg-slate-900 dark:shadow-black/40">
            {{ $slot }}
        </div>
        <form method="POST" action="{{ route('locale') }}" class="mt-5 text-center">
            @csrf
            <input type="hidden" name="locale" value="{{ app()->getLocale() === 'de' ? 'en' : 'de' }}">
            <button class="text-xs text-slate-500 transition-colors hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">{{ app()->getLocale() === 'de' ? 'English' : 'Deutsch' }}</button>
        </form>
    </div>
</div>
</body>
</html>
