@props(['platform'])
<span {{ $attributes->merge(['class' => 'v-badge '.($platform === \App\Enums\Platform::Google ? 'v-tone-blue' : 'v-tone-indigo')]) }}>{{ $platform->label() }}</span>
