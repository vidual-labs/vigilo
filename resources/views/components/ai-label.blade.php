@props(['token' => null, 'model' => null])
{{-- Marks text an AI agent wrote. Every such text carries it; operators must be able to tell it from vigilo's own. --}}
<span {{ $attributes->merge(['class' => 'v-badge v-tone-brand']) }}
      title="{{ __('Written by an AI agent. Check it against the evidence before acting.') }}">
    <svg class="h-3 w-3" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 1.2 9.5 5.700a1.3 1.3 0 0 0 .8.800L14.8 8l-4.5 1.500a1.3 1.3 0 0 0-.8.800L8 14.800l-1.5-4.500a1.3 1.3 0 0 0-.8-.8L1.2 8l4.5-1.500a1.3 1.3 0 0 0 .8-.8L8 1.200Z"/></svg>
    {{ __('AI agent') }}@if ($token) · {{ $token }}@endif
</span>
