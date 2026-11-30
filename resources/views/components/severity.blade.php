@props(['severity'])
<span {{ $attributes->merge(['class' => 'v-badge '.$severity->badgeClasses()]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $severity->dotClasses() }}" aria-hidden="true"></span>
    {{ $severity->label() }}
</span>
