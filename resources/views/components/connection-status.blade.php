@props(['status'])
<span {{ $attributes->merge(['class' => 'v-badge '.$status->badgeClasses()]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $status->dotClasses() }}" aria-hidden="true"></span>
    {{ $status->label() }}
</span>
