@props(['briefing', 'canDiscard' => false])
{{-- An AI agent's briefing for one client: headline, summary, ordered priorities with links to their findings. --}}
<section {{ $attributes->merge(['class' => 'v-card overflow-hidden border-l-4 border-l-brand-500 dark:border-l-brand-500']) }}>
    <div class="flex flex-wrap items-start justify-between gap-3 px-5 pt-4">
        <div class="min-w-0">
            <div class="mb-1.5 flex flex-wrap items-center gap-2">
                <x-ai-label :token="$briefing->apiToken?->name" />
                <span class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Briefing for :client', ['client' => $briefing->client->name]) }} · <x-time :at="$briefing->updated_at" />
                    @if ($briefing->model) · {{ $briefing->model }} @endif
                </span>
                @unless ($briefing->isFresh())
                    <span class="v-badge v-tone-amber">{{ __('May be outdated') }}</span>
                @endunless
            </div>
            <h2 class="text-base font-semibold text-slate-900 dark:text-slate-50">{{ $briefing->headline }}</h2>
        </div>
        @if ($canDiscard)
            <button type="button" wire:click="discardBriefing" wire:confirm="{{ __('Discard this briefing?') }}" class="v-btn-ghost v-btn-sm">{{ __('Discard') }}</button>
        @endif
    </div>
    <div class="px-5 pt-2 pb-5">
        @if ($briefing->summary)
            <p class="max-w-4xl text-sm whitespace-pre-line text-slate-600 dark:text-slate-300">{{ $briefing->summary }}</p>
        @endif
        @if ($briefing->priorities)
            <ol class="mt-4 space-y-3">
                @foreach ($briefing->priorities as $i => $priority)
                    <li class="flex gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-900 text-xs font-semibold text-white tabular-nums dark:bg-brand-600">{{ $i + 1 }}</span>
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-slate-900 dark:text-slate-100">{{ $priority['title'] }}</div>
                            @if (! empty($priority['why']))
                                <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">{{ $priority['why'] }}</p>
                            @endif
                            @if (! empty($priority['steps']))
                                <ul class="mt-1.5 list-disc space-y-0.5 pl-5 text-sm text-slate-600 dark:text-slate-300">
                                    @foreach ($priority['steps'] as $step)
                                        <li>{{ $step }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            @if (! empty($priority['finding_ids']))
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    @foreach ($priority['finding_ids'] as $findingId)
                                        <a href="{{ route('findings.show', $findingId) }}" wire:navigate class="v-badge v-tone-slate hover:text-slate-900 dark:hover:text-white">{{ __('Finding') }} #{{ $findingId }}</a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</section>
