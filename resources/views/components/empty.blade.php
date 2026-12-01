@props(['title', 'text' => null])
<div class="px-4 py-14 text-center">
    <div class="mx-auto mb-3 flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12c2.6-4.3 5.8-6.5 9.5-6.500s6.9 2.2 9.5 6.500c-2.6 4.3-5.8 6.5-9.5 6.500S5.1 16.3 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/></svg>
    </div>
    <div class="text-sm font-medium text-slate-800 dark:text-slate-200">{{ $title }}</div>
    @if ($text)
        <p class="mx-auto mt-1 max-w-md text-sm text-slate-500 dark:text-slate-400">{{ $text }}</p>
    @endif
    {{ $slot }}
</div>
