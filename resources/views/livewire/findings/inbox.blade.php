@php
    $openStatus = \App\Domain\Findings\Enums\FindingStatus::Open;
    $snoozed = \App\Domain\Findings\Enums\FindingStatus::Snoozed;
    $filtered = $client || $severity || $check || $platform || $q || $status !== 'active';
@endphp
<div>
    <x-page-header :title="__('Findings')" :subtitle="__('Everything vigilo found broken or wasting money, across all clients.')">
        <x-slot:actions>
            @if ($lastRun)
                <span class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Last run') }}: <x-time :at="$lastRun->started_at" /> · {{ $lastRun->status->label() }}
                </span>
            @endif
            @if ($this->canOperate())
                <button type="button" wire:click="runNow" wire:loading.attr="disabled" class="v-btn-primary">
                    {{ __('Run all checks now') }}
                </button>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Open findings per severity: plain counts that double as a quick filter. --}}
    <div class="mb-4 flex flex-wrap items-center gap-x-1 gap-y-2 text-sm">
        @foreach ($severities as $s)
            @php($sev = $s->value)
            <button type="button" wire:click="$set('severity', '{{ $severity === $sev ? '' : $sev }}')" wire:key="count-{{ $sev }}"
                    aria-pressed="{{ $severity === $sev ? 'true' : 'false' }}"
                    @class([
                        'inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 transition-colors hover:bg-slate-100 dark:hover:bg-slate-800',
                        'bg-slate-100 font-medium text-slate-900 dark:bg-slate-800 dark:text-slate-100' => $severity === $sev,
                        'text-slate-600 dark:text-slate-400' => $severity !== $sev,
                    ])>
                <span class="h-1.5 w-1.5 rounded-full {{ $s->dotClasses() }}" aria-hidden="true"></span>
                <span class="font-semibold text-slate-900 tabular-nums dark:text-slate-100">{{ $counts[$sev] ?? 0 }}</span>
                {{ __('Open') }} · {{ $s->label() }}
            </button>
        @endforeach
        @if ($activeTotal > 0)
            <span class="ml-auto text-xs text-slate-500 dark:text-slate-400">{{ __(':done of :total analysed by an AI agent', ['done' => $analysed, 'total' => $activeTotal]) }}</span>
        @endif
    </div>

    @if ($briefing)
        <x-ai-briefing :briefing="$briefing" class="mb-5" />
    @endif

    <div class="v-card mb-5 p-4">
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-6">
            <div class="col-span-2 md:col-span-3 lg:col-span-1">
                <label class="v-label" for="f-q">{{ __('Search') }}</label>
                <input id="f-q" type="search" wire:model.live.debounce.400ms="q" placeholder="{{ __('Search…') }}" class="v-input">
            </div>
            <div>
                <label class="v-label" for="f-client">{{ __('Client') }}</label>
                <select id="f-client" wire:model.live="client" class="v-input">
                    <option value="">{{ __('All clients') }}</option>
                    @foreach ($clients as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="v-label" for="f-severity">{{ __('Severity') }}</label>
                <select id="f-severity" wire:model.live="severity" class="v-input">
                    <option value="">{{ __('All severities') }}</option>
                    @foreach ($severities as $s)
                        <option value="{{ $s->value }}">{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="v-label" for="f-status">{{ __('Status') }}</label>
                <select id="f-status" wire:model.live="status" class="v-input">
                    <option value="active">{{ __('Open + acknowledged') }}</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s->value }}">{{ $s->label() }}</option>
                    @endforeach
                    <option value="all">{{ __('All statuses') }}</option>
                </select>
            </div>
            <div>
                <label class="v-label" for="f-check">{{ __('Check') }}</label>
                <select id="f-check" wire:model.live="check" class="v-input">
                    <option value="">{{ __('All checks') }}</option>
                    @foreach ($checks as $key)
                        <option value="{{ $key }}">{{ __('checks.'.$key.'.name') }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="v-label" for="f-platform">{{ __('Platform') }}</label>
                <select id="f-platform" wire:model.live="platform" class="v-input">
                    <option value="">{{ __('All platforms') }}</option>
                    @foreach ($platforms as $p)
                        <option value="{{ $p->value }}">{{ $p->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        @if ($filtered)
            <div class="mt-3 flex items-center gap-3 border-t border-slate-100 pt-3 text-xs dark:border-slate-800">
                <span class="text-slate-500 dark:text-slate-400">{{ trans_choice(':count finding matches|:count findings match', $findings->total(), ['count' => $findings->total()]) }}</span>
                <button type="button" wire:click="resetFilters" class="v-link">{{ __('Reset filters') }}</button>
            </div>
        @endif
    </div>

    @if ($this->canOperate() && count($selected) > 0)
        <div class="mb-3 flex flex-wrap items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm text-white shadow-sm dark:bg-slate-700">
            <span class="mr-2 font-medium">{{ __(':count selected', ['count' => count($selected)]) }}</span>
            <button type="button" wire:click="bulk('acknowledge')" class="rounded-md bg-white/15 px-2.5 py-1 transition-colors hover:bg-white/25">{{ __('Acknowledge') }}</button>
            <button type="button" wire:click="bulk('snooze')" class="rounded-md bg-white/15 px-2.5 py-1 transition-colors hover:bg-white/25">{{ __('Snooze 7 days') }}</button>
            <button type="button" wire:click="bulk('resolve')" class="rounded-md bg-white/15 px-2.5 py-1 transition-colors hover:bg-white/25">{{ __('Resolve') }}</button>
        </div>
    @endif

    <div class="v-card">
        @if ($findings->isEmpty())
            <x-empty :title="__('Nothing to see here.')" :text="__('No findings match these filters. When a check spots a problem it shows up here — and in tomorrow\'s digest.')" />
        @else
            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($findings as $finding)
                    @php($analysis = $finding->analysis)
                    <li wire:key="finding-{{ $finding->id }}"
                        class="flex flex-wrap gap-3 px-4 py-3.5 transition-colors first:rounded-t-xl last:rounded-b-xl hover:bg-slate-50 sm:flex-nowrap dark:hover:bg-slate-800/50">
                        @if ($this->canOperate())
                            <input type="checkbox" wire:model.live="selected" value="{{ $finding->id }}" class="v-check mt-1" aria-label="{{ __('Select') }}">
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-severity :severity="$finding->severity" />
                                @if ($finding->status !== $openStatus)
                                    <x-status-badge :status="$finding->status" />
                                    @if ($finding->status->isActive() && $finding->statusSetByAgent())
                                        <span class="text-xs text-brand-700 dark:text-brand-400">{{ __('by AI agent') }}</span>
                                    @endif
                                @endif
                                @if ($finding->opened_at->greaterThan(now()->subDay()) && $finding->status->isActive())
                                    <span class="v-badge v-tone-brand">{{ __('New') }}</span>
                                @endif
                                @if ($finding->platform)
                                    <x-platform-badge :platform="$finding->platform" />
                                @endif
                                <span class="text-xs text-slate-500 dark:text-slate-400">{{ $finding->client?->name }} · {{ $finding->checkLabel() }}</span>
                            </div>
                            <a href="{{ route('findings.show', $finding) }}" wire:navigate class="mt-1.5 block font-medium text-slate-900 hover:underline dark:text-slate-100">
                                {{ $finding->title() }}
                            </a>
                            @if ($analysis && ! $analysis->isStaleFor($finding))
                                <p class="mt-1 flex max-w-4xl gap-1.5 text-sm text-slate-600 dark:text-slate-300">
                                    <svg class="mt-1 h-3 w-3 shrink-0 text-brand-600 dark:text-brand-400" viewBox="0 0 16 16" fill="currentColor" role="img" aria-label="{{ __('AI agent') }}"><path d="M8 1.2 9.5 5.700a1.3 1.3 0 0 0 .8.800L14.8 8l-4.5 1.500a1.3 1.3 0 0 0-.8.800L8 14.800l-1.5-4.500a1.3 1.3 0 0 0-.8-.8L1.2 8l4.5-1.500a1.3 1.3 0 0 0 .8-.8L8 1.200Z"/></svg>
                                    <span>{{ $analysis->summary }}</span>
                                </p>
                            @endif
                            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                {{ __('Detected') }} <x-time :at="$finding->opened_at" />
                                · {{ __('last seen') }} <x-time :at="$finding->last_detected_at" />
                                @if ($finding->status === $snoozed && $finding->snoozed_until)
                                    · {{ __('snoozed until :date', ['date' => $finding->snoozed_until->setTimezone(config('vigilo.timezone'))->isoFormat('L')]) }}
                                @endif
                            </div>
                        </div>
                        @if ($this->canOperate())
                            <div class="ml-7 flex shrink-0 items-start gap-1.5 sm:ml-0" x-data="{ open: false }">
                                @if ($finding->status === $openStatus)
                                    <button type="button" wire:click="acknowledge({{ $finding->id }})" class="v-btn-secondary v-btn-sm">{{ __('Acknowledge') }}</button>
                                @elseif ($finding->status->isActive())
                                    <button type="button" wire:click="reopen({{ $finding->id }})" class="v-btn-secondary v-btn-sm">{{ __('Reopen') }}</button>
                                @endif
                                @if ($finding->status->isActive())
                                    <div class="relative">
                                        <button type="button" @click="open = !open" @click.outside="open = false" class="v-btn-ghost v-btn-sm" aria-label="{{ __('More') }}" :aria-expanded="open">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><circle cx="4" cy="10" r="1.6"/><circle cx="10" cy="10" r="1.6"/><circle cx="16" cy="10" r="1.6"/></svg>
                                        </button>
                                        <div x-show="open" x-cloak x-transition.opacity.duration.100ms class="v-menu right-0 w-48">
                                            @foreach ($snoozeDays as $days)
                                                <button type="button" wire:click="snooze({{ $finding->id }}, {{ $days }})" @click="open = false" class="v-menu-item">{{ trans_choice('Snooze :count day|Snooze :count days', $days, ['count' => $days]) }}</button>
                                            @endforeach
                                            <hr class="my-1 border-slate-100 dark:border-slate-800">
                                            <button type="button" wire:click="resolve({{ $finding->id }})" @click="open = false" class="v-menu-item">{{ __('Mark resolved') }}</button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($findings->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-700/50">
                    {{ $findings->links('components.pagination') }}
                </div>
            @endif
        @endif
    </div>
</div>
