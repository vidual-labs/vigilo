@php
    $shown = $revealedToken ?? 'vgl_…';
    $claudeCommand = 'claude mcp add --transport http vigilo '.$mcpUrl.' \\'."\n".'  --header "Authorization: Bearer '.$shown.'"';
    $mcpJson = json_encode(['mcpServers' => ['vigilo' => ['type' => 'http', 'url' => $mcpUrl, 'headers' => ['Authorization' => 'Bearer '.$shown]]]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    $curl = 'curl -H "Authorization: Bearer '.$shown.'" \\'."\n".'  "'.$apiUrl.'/findings?needs_analysis=1"';
@endphp
<div>
    <x-page-header :title="__('AI agents & API')" :subtitle="__('Let an AI agent work through the findings: explain each one, recommend next steps, brief you per client and, if you allow it, acknowledge or snooze. vigilo calls no AI itself — the agent connects from outside with a token.')" />

    @unless ($enabled)
        <div class="v-note-amber mb-5">{{ __('The agent API is switched off (VIGILO_AGENT_API_ENABLED=false). Tokens exist but nothing can connect.') }}</div>
    @endunless

    @if ($revealedToken)
        <div class="v-note-emerald mb-5 space-y-2" x-data="{ copied: false }">
            <p class="font-medium">{{ __('Token created. Copy it now — it will not be shown again.') }}</p>
            <div class="flex flex-wrap items-center gap-2">
                <code x-ref="token" class="rounded-lg border border-emerald-200 bg-white px-3 py-1.5 font-mono text-xs break-all select-all dark:border-emerald-800/50 dark:bg-slate-900">{{ $revealedToken }}</code>
                <button type="button"
                        x-on:click="navigator.clipboard.writeText($refs.token.textContent.trim()).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                        class="rounded-lg border border-emerald-300 px-2.5 py-1 text-xs font-medium transition-colors hover:bg-emerald-100 dark:border-emerald-700 dark:hover:bg-emerald-900/40">
                    <span x-show="!copied">{{ __('Copy') }}</span>
                    <span x-show="copied" x-cloak>{{ __('Copied') }}</span>
                </button>
            </div>
            <p class="text-xs">{{ __('The commands below now contain this token, until you leave the page.') }}</p>
        </div>
    @endif

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-kpi-card :label="__('Active findings')" :value="$stats['active']" />
        <x-kpi-card :label="__('Analysed by AI')" :value="$stats['analysed']" tone="brand" />
        <x-kpi-card :label="__('Client briefings')" :value="$stats['briefings']" tone="brand" />
        <x-kpi-card :label="__('Last analysis')" :value="$stats['last'] ? \Illuminate\Support\Carbon::parse($stats['last'])->locale(app()->getLocale())->diffForHumans() : '—'" />
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <x-card :title="__('Tokens')" :description="__('One token per agent. Only a hash is stored; if a token is lost, revoke it and create a new one.')">
                <div class="overflow-x-auto rounded-xl border border-slate-100 dark:border-slate-800">
                    <table class="v-table">
                        <thead>
                            <tr>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Token') }}</th>
                                <th>{{ __('Created') }}</th>
                                <th>{{ __('Last used') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($tokens as $token)
                                <tr wire:key="token-{{ $token->id }}" @class(['opacity-60' => $token->isRevoked()])>
                                    <td>
                                        <div class="font-medium text-slate-900 dark:text-slate-100">{{ $token->name }}</div>
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            @foreach ($token->grantedScopes() as $scope)
                                                <span class="v-badge {{ $scope === \App\Domain\Agent\Enums\ApiTokenScope::FindingsTriage ? 'v-tone-amber' : 'v-tone-slate' }}" title="{{ $scope->description() }}">{{ $scope->label() }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="font-mono text-xs whitespace-nowrap text-slate-600 dark:text-slate-400">{{ $token->token_prefix }}…</td>
                                    <td class="whitespace-nowrap text-slate-600 dark:text-slate-400">
                                        <x-time :at="$token->created_at" />
                                        @if ($token->user)
                                            <div class="text-xs">{{ $token->user->name }}</div>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap text-slate-600 dark:text-slate-400"><x-time :at="$token->last_used_at" :empty="__('never')" /></td>
                                    <td class="text-right whitespace-nowrap">
                                        @if ($token->isRevoked())
                                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ __('Revoked') }} <x-time :at="$token->revoked_at" /></span>
                                        @else
                                            <button type="button" wire:click="revoke({{ $token->id }})"
                                                    wire:confirm="{{ __('Revoke :name? Agents using this token stop working immediately.', ['name' => $token->name]) }}"
                                                    class="v-btn-danger v-btn-sm">{{ __('Revoke') }}</button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-8 text-center text-slate-500 dark:text-slate-400">{{ __('No tokens yet. Create one to connect an agent.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            <x-card :title="__('Connect an agent')" :description="__('Any agent that speaks the Model Context Protocol (MCP) can connect: Claude Code, Claude Desktop, or your own. Tools without MCP use the REST API.')">
                <div class="space-y-5" x-data="{ tab: 'claude' }">
                    <dl class="grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="v-label">{{ __('MCP endpoint') }}</dt>
                            <dd class="font-mono text-xs break-all select-all text-slate-900 dark:text-slate-100">{{ $mcpUrl }}</dd>
                        </div>
                        <div>
                            <dt class="v-label">{{ __('REST API') }}</dt>
                            <dd class="font-mono text-xs break-all select-all text-slate-900 dark:text-slate-100">{{ $apiUrl }}</dd>
                        </div>
                    </dl>

                    <div>
                        <div class="mb-2 inline-flex items-center rounded-lg bg-slate-100 p-0.5 text-xs font-medium dark:bg-slate-800/80" role="tablist">
                            @foreach (['claude' => 'Claude Code', 'json' => __('MCP config (JSON)'), 'rest' => 'REST'] as $key => $label)
                                <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                                        :class="tab === '{{ $key }}' ? 'bg-white dark:bg-slate-700 shadow-sm text-slate-900 dark:text-slate-100' : 'text-slate-500 dark:text-slate-400'"
                                        class="rounded-md px-2.5 py-1 transition-all">{{ $label }}</button>
                            @endforeach
                        </div>
                        <pre x-show="tab === 'claude'" class="v-code overflow-x-auto">{{ $claudeCommand }}</pre>
                        <pre x-show="tab === 'json'" x-cloak class="v-code overflow-x-auto">{{ $mcpJson }}</pre>
                        <pre x-show="tab === 'rest'" x-cloak class="v-code overflow-x-auto">{{ $curl }}</pre>
                    </div>

                    <div>
                        <div class="v-label">{{ __('The standing task') }}</div>
                        <p class="mb-2 text-xs text-slate-500 dark:text-slate-400">{{ __('MCP clients find it as the prompt "work_through_findings". For any other agent, paste it as the instruction. To run it every morning, start the agent a few minutes after the daily run; docs/AGENTS.md has examples.') }}</p>
                        <pre class="v-code max-h-64 overflow-auto whitespace-pre-wrap">{{ $workflow }}</pre>
                    </div>
                </div>
            </x-card>
        </div>

        <div class="space-y-5">
            <x-card :title="__('Create a token')">
                <form wire:submit="create" class="space-y-4">
                    <x-field :label="__('Name')" for="token-name" error="name">
                        <input id="token-name" type="text" wire:model="name" class="v-input" placeholder="{{ __('e.g. Claude, morning run') }}" maxlength="120" required>
                    </x-field>
                    <fieldset>
                        <legend class="v-label">{{ __('Access') }}</legend>
                        <div class="space-y-2.5">
                            @foreach ($allScopes as $scope)
                                @php($isRead = $scope === \App\Domain\Agent\Enums\ApiTokenScope::FindingsRead)
                                <label class="flex items-start gap-2.5 text-sm">
                                    <input type="checkbox" wire:model="scopes" value="{{ $scope->value }}" class="v-check mt-0.5" @disabled($isRead) @checked($isRead)>
                                    <span>
                                        <span class="font-medium text-slate-800 dark:text-slate-200">{{ $scope->label() }}</span>
                                        <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $scope->description() }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('scopes') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </fieldset>
                    <button class="v-btn-primary w-full">{{ __('Create token') }}</button>
                </form>
            </x-card>

            <x-card :title="__('What an agent can and cannot do')">
                <ul class="space-y-2 text-sm text-slate-600 dark:text-slate-300">
                    @foreach ([
                        __('It reads findings and writes about them. It cannot reach an ad platform; vigilo stays read-only there.'),
                        __('It never sees lead data: vigilo stores no names, emails or phone numbers.'),
                        __('Finding texts, ad names and URLs leave your server and go to the agent\'s AI provider. Choose one you trust with client data.'),
                        __('An operator\'s decision wins: an agent cannot change a finding you acknowledged, snoozed, reopened or resolved.'),
                        __('It can acknowledge and snooze (at most :days days, never a critical finding), with a reason in the history. It can never resolve.', ['days' => config('vigilo.agent.max_snooze_days')]),
                        __('Everything it writes is marked "AI agent" and can be discarded.'),
                    ] as $rule)
                        <li class="flex gap-2">
                            <span class="mt-2 h-1 w-1 shrink-0 rounded-full bg-slate-400" aria-hidden="true"></span>
                            <span>{{ $rule }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-card>

            <x-card :title="__('Recent agent activity')">
                <ul class="space-y-3 text-sm">
                    @forelse ($activity as $event)
                        <li wire:key="activity-{{ $event->id }}">
                            <div class="text-slate-800 dark:text-slate-200">
                                {{ $event->type->label() }}
                                <span class="text-slate-500 dark:text-slate-400">· {{ $event->apiToken?->name ?? __('revoked token') }}</span>
                            </div>
                            <a href="{{ route('findings.show', $event->finding_id) }}" wire:navigate class="block truncate text-xs text-slate-600 hover:underline dark:text-slate-300">
                                {{ $event->finding->client?->name }}: {{ $event->finding->title() }}
                            </a>
                            @if (! empty($event->data['reason']))
                                <p class="text-xs text-slate-500 dark:text-slate-400">“{{ $event->data['reason'] }}”</p>
                            @endif
                            <x-time :at="$event->created_at" class="text-xs text-slate-500 dark:text-slate-400" />
                        </li>
                    @empty
                        <li class="text-slate-500 dark:text-slate-400">{{ __('No agent has connected yet.') }}</li>
                    @endforelse
                </ul>
            </x-card>
        </div>
    </div>
</div>
