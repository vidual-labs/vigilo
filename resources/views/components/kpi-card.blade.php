@props(['label' => '', 'value' => 0, 'tone' => 'slate', 'hint' => null, 'active' => false])
{{-- Same KPI card as lodgely: a coloured hairline on top, label, big number. --}}
@php
    $tones = [
        'slate' => ['text' => 'text-slate-900 dark:text-slate-100', 'bar' => 'bg-slate-300 dark:bg-slate-600'],
        'rose' => ['text' => 'text-rose-700 dark:text-rose-400', 'bar' => 'bg-rose-500'],
        'amber' => ['text' => 'text-amber-700 dark:text-amber-400', 'bar' => 'bg-amber-500'],
        'sky' => ['text' => 'text-sky-700 dark:text-sky-400', 'bar' => 'bg-sky-500'],
        'emerald' => ['text' => 'text-emerald-700 dark:text-emerald-400', 'bar' => 'bg-emerald-500'],
        'brand' => ['text' => 'text-brand-700 dark:text-brand-400', 'bar' => 'bg-brand-500'],
    ];
    $conf = $tones[$tone] ?? $tones['slate'];
    $muted = (string) $value === '0';
@endphp
<div {{ $attributes->class([
    'relative overflow-hidden rounded-xl border bg-white p-4 text-left shadow-sm transition-colors dark:bg-slate-900',
    'border-slate-200 dark:border-slate-700/50' => ! $active,
    'border-brand-500 ring-2 ring-brand-500/30 dark:border-brand-500' => $active,
]) }}>
    <div class="absolute inset-x-0 top-0 h-0.5 {{ $conf['bar'] }}"></div>
    <div class="text-xs font-medium tracking-wide text-slate-500 uppercase dark:text-slate-400">{{ $label }}</div>
    <div class="mt-2 text-2xl font-semibold tabular-nums {{ $muted ? 'text-slate-400 dark:text-slate-600' : $conf['text'] }}">{{ $value }}</div>
    @if ($hint)
        <div class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</div>
    @endif
</div>
