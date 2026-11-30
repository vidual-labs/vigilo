@php
    $open = \App\Domain\Findings\Enums\FindingStatus::Open;
    $analysis = $finding->analysis;
    $stale = $analysis?->isStaleFor($finding);
@endphp
<div>
    <a href="{{ route('findings.index') }}" wire:navigate class="mb-4 inline-flex items-center gap-1 text-sm text-slate-500 transition-colors hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">
        <span aria-hidden="true">←</span> {{ __('All findings') }}
    </a>

    <div class="v-card relative mb-5 overflow-hidden p-5 pl-6">
        <span class="absolute inset-y-0 left-0 w-1 {{ $finding->status->isActive() ? $finding->severity->dotClasses() : 'bg-slate-200 dark:bg-slate-700' }}" aria-hidden="true"></span>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="mb-2 flex flex-wrap items-center gap-1.5">
                    <x-severity :severity="$finding->severity" />
                    <x-status-badge :status="$finding->status" />
                    @if ($finding->status->isActive() && $finding->status !== $open && $finding->statusSetByAgent())
                        <span class="text-xs text-brand-700 dark:text-brand-400">{{ __('by AI agent') }}</span>
                    @endif
                    @if ($finding->platform)
                        <x-platform-badge :platform="$finding->platform" />
                    @endif
                </div>
                <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-50">{{ $finding->title() }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    <a href="{{ route('clients.edit', $finding->client) }}" wire:navigate class="v-link">{{ $finding->client->name }}</a>
                    · {{ $finding->checkLabel() }} · #{{ $finding->id }}
                </p>
            </div>
            @if ($this->canOperate() && $finding->status->isActive())
                <div class="flex flex-wrap gap-2" x-data="{ open: false }">
                    @if ($finding->status === $open)
                        <button type="button" wire:click="acknowledge" class="v-btn-secondary">{{ __('Acknowledge') }}</button>
                    @else
                        <button type="button" wire:click="reopen" class="v-btn-secondary">{{ __('Reopen') }}</button>
                    @endif
                    <div class="relative">
                        <button type="button" class="v-btn-secondary" @click="open = !open" @click.outside="open = false" :aria-expanded="open">
                            {{ __('Snooze') }}
                            <svg class="h-3 w-3 transition-transform" :class="open && 'rotate-180'" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M3 4.5 6 7.5 9 4.5"/></svg>
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity.duration.100ms class="v-menu right-0 w-40">
                            @foreach ($snoozeDays as $days)
                                <button type="button" wire:click="snooze({{ $days }})" @click="open = false" class="v-menu-item">{{ trans_choice(':count day|:count days', $days, ['count' => $days]) }}</button>
                            @endforeach
                        </div>
                    </div>
                    <button type="button" wire:click="resolve" class="v-btn-primary">{{ __('Mark resolved') }}</button>
                </div>
            @endif
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            @if ($analysis)
                <section class="v-card overflow-hidden border-l-4 border-l-brand-500 dark:border-l-brand-500">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ __('AI analysis') }}</h2>
                            <x-ai-label :token="$analysis->apiToken?->name" />
                            <span class="v-badge {{ $analysis->confidence->badgeClasses() }}">{{ $analysis->confidence->label() }}</span>
                            @if ($stale)
                                <span class="v-badge v-tone-amber" title="{{ __('The finding came back or changed severity after this was written.') }}">{{ __('May be outdated') }}</span>
                            @endif
                        </div>
                        @if ($this->canOperate())
                            <button type="button" wire:click="discardAnalysis" wire:confirm="{{ __('Discard this analysis?') }}" class="v-btn-ghost v-btn-sm">{{ __('Discard') }}</button>
                        @endif
                    </div>
                    <div class="space-y-4 p-5">
                        <p class="text-sm font-medium whitespace-pre-line text-slate-900 dark:text-slate-100">{{ $analysis->summary }}</p>
                        @if ($analysis->likely_cause)
                            <div>
                                <div class="v-label">{{ __('Likely cause') }}</div>
                                <p class="text-sm whitespace-pre-line text-slate-600 dark:text-slate-300">{{ $analysis->likely_cause }}</p>
                            </div>
                        @endif
                        @if ($analysis->steps)
                            <div>
                                <div class="v-label">{{ __('Recommended next steps') }}</div>
                                <ol class="space-y-1.5">
                                    @foreach ($analysis->steps as $i => $step)
                                        <li class="flex gap-2.5 text-sm text-slate-700 dark:text-slate-300">
                                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[11px] font-semibold text-slate-600 tabular-nums dark:bg-slate-800 dark:text-slate-300">{{ $i + 1 }}</span>
                                            <span>{{ $step }}</span>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                        <p class="border-t border-slate-100 pt-3 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                            {{ __('Written by an AI agent. Check it against the evidence before acting.') }}
                            · <x-time :at="$analysis->updated_at" />
                            @if ($analysis->model) · {{ $analysis->model }} @endif
                        </p>
                    </div>
                </section>
            @endif

            <x-card :title="__('What vigilo saw')">
                <p class="mb-4 text-sm text-slate-600 dark:text-slate-300">{{ __('checks.'.$finding->check_key.'.description') }}</p>
                <x-evidence :evidence="$finding->evidence" />
            </x-card>
            <x-card :title="__('What to do')">
                <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('checks.'.$finding->check_key.'.advice') }}</p>
                <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">{{ __('vigilo is read-only: it never changes campaigns, budgets or keywords. Fix the cause in the ad platform; the finding resolves itself on the next run.') }}</p>
            </x-card>
        </div>

        <div class="space-y-5">
            <x-card :title="__('Details')">
                @php($row = 'flex justify-between gap-3 py-1.5')
                <dl class="-my-1.5 divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    <div class="{{ $row }}"><dt class="text-slate-500 dark:text-slate-400">{{ __('First detected') }}</dt><dd class="text-right"><x-time :at="$finding->first_detected_at" /></dd></div>
                    <div class="{{ $row }}"><dt class="text-slate-500 dark:text-slate-400">{{ __('Open since') }}</dt><dd class="text-right"><x-time :at="$finding->opened_at" /></dd></div>
                    <div class="{{ $row }}"><dt class="text-slate-500 dark:text-slate-400">{{ __('Last seen') }}</dt><dd class="text-right"><x-time :at="$finding->last_detected_at" /></dd></div>
                    <div class="{{ $row }}"><dt class="text-slate-500 dark:text-slate-400">{{ __('Seen in runs') }}</dt><dd class="tabular-nums">{{ $finding->occurrences }}</dd></div>
                    @if ($finding->reopen_count)
                        <div class="{{ $row }}"><dt class="text-slate-500 dark:text-slate-400">{{ __('Came back') }}</dt><dd class="tabular-nums">{{ trans_choice(':count time|:count times', $finding->reopen_count, ['count' => $finding->reopen_count]) }}</dd></div>
                    @endif
                    @if ($finding->acknowledgedBy)
                        <div class="{{ $row }}"><dt class="text-slate-500 dark:text-slate-400">{{ __('Acknowledged by') }}</dt><dd class="text-right">{{ $finding->acknowledgedBy->name }}</dd></div>
                    @endif
                    @if ($finding->snoozed_until)
                        <div class="{{ $row }}"><dt class="text-slate-500 dark:text-slate-400">{{ __('Snoozed until') }}</dt><dd class="text-right">{{ $finding->snoozed_until->setTimezone(config('vigilo.timezone'))->isoFormat('L LT') }}</dd></div>
                    @endif
                    @if ($finding->resolved_at)
                        <div class="{{ $row }}"><dt class="text-slate-500 dark:text-slate-400">{{ __('Resolved') }}</dt><dd class="text-right"><x-time :at="$finding->resolved_at" /> · {{ $finding->resolvedBy?->name ?? __('automatically') }}</dd></div>
                    @endif
                </dl>
            </x-card>

            <x-card :title="__('History')">
                <ol class="relative space-y-4 text-sm before:absolute before:top-2 before:bottom-2 before:left-[3px] before:w-px before:bg-slate-200 dark:before:bg-slate-700">
                    @foreach ($finding->events as $event)
                        @php($byAgent = $event->api_token_id !== null)
                        <li class="relative flex gap-3">
                            <span class="mt-1.5 h-[7px] w-[7px] shrink-0 rounded-full ring-4 ring-white dark:ring-slate-900 {{ $byAgent ? 'bg-brand-500' : ($event->user ? 'bg-slate-900 dark:bg-slate-100' : 'bg-slate-300 dark:bg-slate-600') }}"></span>
                            <div class="min-w-0">
                                <div class="text-slate-800 dark:text-slate-200">
                                    {{ $event->type->label() }}
                                    @if (isset($event->data['to']))
                                        → {{ \App\Domain\Findings\Enums\Severity::tryFrom($event->data['to'])?->label() }}
                                    @endif
                                    @if ($event->user)
                                        <span class="text-slate-500 dark:text-slate-400">· {{ $event->user->name }}</span>
                                    @elseif ($byAgent)
                                        <span class="text-brand-700 dark:text-brand-400">· {{ __('AI agent') }}{{ $event->apiToken ? ' ('.$event->apiToken->name.')' : '' }}</span>
                                    @elseif ($event->type === \App\Domain\Findings\Enums\FindingEventType::Resolved)
                                        <span class="text-slate-500 dark:text-slate-400">· {{ __('automatically') }}</span>
                                    @endif
                                </div>
                                @if (! empty($event->data['reason']))
                                    <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">“{{ $event->data['reason'] }}”</p>
                                @endif
                                <x-time :at="$event->created_at" class="text-xs text-slate-500 dark:text-slate-400" />
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-card>
        </div>
    </div>
</div>
