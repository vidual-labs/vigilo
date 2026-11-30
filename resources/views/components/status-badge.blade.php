@props(['status'])
@php
    $classes = match ($status) {
        \App\Domain\Findings\Enums\FindingStatus::Open => 'v-tone-solid',
        \App\Domain\Findings\Enums\FindingStatus::Acknowledged => 'v-tone-violet',
        \App\Domain\Findings\Enums\FindingStatus::Snoozed => 'v-tone-slate',
        \App\Domain\Findings\Enums\FindingStatus::Resolved => 'v-tone-emerald',
    };
@endphp
<span {{ $attributes->merge(['class' => 'v-badge '.$classes]) }}>{{ $status->label() }}</span>
