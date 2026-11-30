<?php

namespace App\Domain\Agent;

use App\Domain\Agent\Enums\ApiTokenScope;
use App\Domain\Agent\Enums\Confidence;
use App\Domain\Checks\CheckRegistry;
use App\Domain\Findings\Enums\FindingEventType;
use App\Domain\Findings\Enums\FindingStatus;
use App\Domain\Findings\Enums\Severity;
use App\Domain\Findings\Services\FindingActions;
use App\Domain\Findings\Services\FindingReconciler;
use App\Models\ApiToken;
use App\Models\Client;
use App\Models\ClientBriefing;
use App\Models\Finding;
use App\Models\FindingAnalysis;
use App\Models\FindingEvent;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Everything an AI agent can do in vigilo. The MCP endpoint and the REST API
 * are two thin doors onto this one class, so both follow the same rules:
 *
 *  - An agent reads findings and writes about them. It has no way to reach an
 *    ad platform: vigilo stays read-only there.
 *  - An agent never sees lead PII, because vigilo stores none.
 *  - A person's decision wins. An agent may acknowledge or snooze a finding
 *    only while no operator has decided on it, and it never resolves one.
 *
 * Everything is returned in English with formatted values, the way webhook
 * payloads are; the agent writes its texts in config('vigilo.agent.language').
 */
class AgentToolbox
{
    public const MAX_LIMIT = 100;

    public const STATUS_ACTIONS = ['acknowledge', 'snooze', 'reopen'];

    public function __construct(
        private readonly FindingActions $actions,
        private readonly FindingReconciler $reconciler,
        private readonly CheckRegistry $checks,
    ) {}

    /**
     * Clients with their open findings and the current briefing.
     *
     * @return array{clients: list<array<string, mixed>>}
     */
    public function listClients(ApiToken $token): array
    {
        $this->authorize($token, ApiTokenScope::FindingsRead);

        $counts = $this->findings()->active()
            ->selectRaw('client_id, severity, count(*) as n')->groupBy('client_id', 'severity')
            ->toBase()->get()->groupBy('client_id');

        $clients = $this->clients()->active()->with('briefing')->orderBy('name')->get();

        return ['clients' => $clients->map(function (Client $client) use ($counts) {
            $own = ($counts[$client->id] ?? collect())->pluck('n', 'severity');

            return [
                'id' => $client->id,
                'name' => $client->name,
                'currency' => $client->currency,
                'timezone' => $client->timezone,
                'active_findings' => [
                    'critical' => (int) ($own['critical'] ?? 0),
                    'warning' => (int) ($own['warning'] ?? 0),
                    'info' => (int) ($own['info'] ?? 0),
                ],
                'briefing' => $client->briefing ? $this->briefingPayload($client->briefing) : null,
            ];
        })->all()];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{findings: list<array<string, mixed>>, next_after_id: int|null, language: string}
     */
    public function listFindings(ApiToken $token, array $input): array
    {
        $this->authorize($token, ApiTokenScope::FindingsRead);

        $input = $this->validate($input, [
            'status' => ['nullable', Rule::in(['active', 'all', ...array_column(FindingStatus::cases(), 'value')])],
            'severity' => ['nullable', Rule::enum(Severity::class)],
            'client_id' => ['nullable', 'integer'],
            'check' => ['nullable', Rule::in($this->checks->keys())],
            'needs_analysis' => ['nullable', 'boolean'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_LIMIT],
            'after_id' => ['nullable', 'integer', 'min:0'],
        ]);

        $status = $input['status'] ?? 'active';
        $limit = (int) ($input['limit'] ?? 50);

        $query = $this->findings()
            ->with(['client', 'analysis', 'statusEvent'])
            ->when($status === 'active', fn (Builder $q) => $q->whereIn('status', [FindingStatus::Open->value, FindingStatus::Acknowledged->value]))
            ->when(! in_array($status, ['active', 'all'], true), fn (Builder $q) => $q->where('status', $status))
            ->when(isset($input['severity']), fn (Builder $q) => $q->where('severity', $input['severity']))
            ->when(isset($input['client_id']), fn (Builder $q) => $q->where('client_id', (int) $input['client_id']))
            ->when(isset($input['check']), fn (Builder $q) => $q->where('check_key', $input['check']))
            ->when(isset($input['after_id']), fn (Builder $q) => $q->where('id', '>', (int) $input['after_id']))
            // "Needs analysis": none yet, or written for an earlier state of the finding.
            ->when((bool) ($input['needs_analysis'] ?? false), fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->whereDoesntHave('analysis')
                ->orWhereHas('analysis', fn (Builder $a) => $a
                    ->whereColumn('finding_analyses.severity', '!=', 'findings.severity')
                    ->orWhereColumn('finding_analyses.finding_opened_at', '<', 'findings.opened_at'))));

        // Stable id order so `after_id` pages never skip or repeat a finding.
        $rows = $query->orderBy('id')->limit($limit + 1)->get();
        $more = $rows->count() > $limit;
        $rows = $rows->take($limit);

        return [
            'findings' => $rows->map(fn (Finding $f) => $this->findingSummary($f))->values()->all(),
            'next_after_id' => $more ? (int) $rows->last()->id : null,
            'language' => $this->language(),
        ];
    }

    /** @return array<string, mixed> */
    public function getFinding(ApiToken $token, int $id): array
    {
        $this->authorize($token, ApiTokenScope::FindingsRead);

        $finding = $this->finding($id);
        $finding->load(['events.user', 'events.apiToken']);

        $others = $this->findings()->active()->where('client_id', $finding->client_id)->whereKeyNot($finding->id)
            ->orderBySeverity()->orderByDesc('opened_at')->limit(30)->get();

        return $this->findingSummary($finding) + [
            'check_description' => __('checks.'.$finding->check_key.'.description', [], 'en'),
            'check_advice' => __('checks.'.$finding->check_key.'.advice', [], 'en'),
            'evidence' => $this->evidence($finding->evidence ?? []),
            'history' => $finding->events->map(fn (FindingEvent $e) => array_filter([
                'event' => $e->type->value,
                'at' => $e->created_at->toIso8601String(),
                'by' => $e->user ? 'operator' : ($e->api_token_id ? 'agent' : 'vigilo'),
                'reason' => $e->data['reason'] ?? null,
            ]))->values()->all(),
            'other_active_findings_of_client' => $others->map(fn (Finding $f) => [
                'id' => $f->id,
                'check' => $f->check_key,
                'severity' => $f->severity->value,
                'platform' => $f->platform?->value,
                'title' => $f->title('en'),
            ])->all(),
            'language' => $this->language(),
        ];
    }

    /**
     * Save (or replace) the analysis of a finding.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function saveAnalysis(ApiToken $token, int $id, array $input): array
    {
        $this->authorize($token, ApiTokenScope::FindingsAnalyze);
        $finding = $this->finding($id);

        $input = $this->validate($input, [
            'summary' => ['required', 'string', 'min:10', 'max:600'],
            'likely_cause' => ['nullable', 'string', 'max:2000'],
            'recommended_steps' => ['nullable', 'array', 'max:8'],
            'recommended_steps.*' => ['string', 'min:3', 'max:400'],
            'confidence' => ['required', Rule::enum(Confidence::class)],
            'model' => ['nullable', 'string', 'max:80'],
        ]);

        $analysis = DB::transaction(function () use ($finding, $token, $input) {
            $analysis = FindingAnalysis::query()->updateOrCreate(['finding_id' => $finding->id], [
                'api_token_id' => $token->id,
                'summary' => trim($input['summary']),
                'likely_cause' => $this->text($input['likely_cause'] ?? null),
                'steps' => array_values(array_map('trim', $input['recommended_steps'] ?? [])),
                'confidence' => $input['confidence'],
                'model' => $this->text($input['model'] ?? null),
                'language' => $this->language(),
                'severity' => $finding->severity,
                'finding_opened_at' => $finding->opened_at,
            ]);
            // Touch even when the text is unchanged, so "analysed <when>" is honest.
            $analysis->touch();
            $this->reconciler->event($finding, FindingEventType::Analyzed, apiTokenId: $token->id);

            return $analysis;
        });

        return ['saved' => true, 'finding_id' => $finding->id, 'analysis' => $this->analysisPayload($analysis, $finding)];
    }

    /**
     * Acknowledge, snooze or reopen — within the limits described on the class.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function setStatus(ApiToken $token, int $id, array $input): array
    {
        $this->authorize($token, ApiTokenScope::FindingsTriage);
        $finding = $this->finding($id);

        $maxDays = max(1, (int) config('vigilo.agent.max_snooze_days'));
        $input = $this->validate($input, [
            'action' => ['required', Rule::in(self::STATUS_ACTIONS)],
            'days' => ['nullable', 'integer', 'min:1', 'max:'.$maxDays],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);
        $reason = trim($input['reason']);

        if ($blocked = $this->statusChangeBlocked($finding)) {
            throw AgentException::conflict($blocked);
        }

        match ($input['action']) {
            'acknowledge' => $finding->status === FindingStatus::Open
                ? $this->actions->acknowledge($finding, $token, $reason)
                : throw AgentException::conflict('Only an open finding can be acknowledged; this one is '.$finding->status->value.'.'),
            'snooze' => $this->snooze($finding, $token, (int) ($input['days'] ?? 1), $reason),
            'reopen' => $finding->statusSetByAgent() && $finding->status !== FindingStatus::Open
                ? $this->actions->reopen($finding, $token, $reason)
                : throw AgentException::conflict('Only a finding an agent acknowledged or snoozed can be reopened by an agent.'),
            default => throw new AgentException('Unknown action.'),
        };

        $finding->refresh()->load('statusEvent');

        return ['saved' => true, 'finding_id' => $finding->id, 'status' => $finding->status->value, 'snoozed_until' => $finding->snoozed_until?->toIso8601String()];
    }

    /**
     * Save (or replace) the briefing of a client.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function saveBriefing(ApiToken $token, int $clientId, array $input): array
    {
        $this->authorize($token, ApiTokenScope::FindingsAnalyze);

        $client = $this->clients()->find($clientId) ?? throw AgentException::notFound('Unknown client id '.$clientId.'.');

        $input = $this->validate($input, [
            'headline' => ['required', 'string', 'min:5', 'max:200'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'priorities' => ['nullable', 'array', 'max:10'],
            'priorities.*.title' => ['required', 'string', 'min:3', 'max:200'],
            'priorities.*.why' => ['nullable', 'string', 'max:600'],
            'priorities.*.finding_ids' => ['nullable', 'array', 'max:30'],
            'priorities.*.finding_ids.*' => ['integer'],
            'priorities.*.steps' => ['nullable', 'array', 'max:6'],
            'priorities.*.steps.*' => ['string', 'min:3', 'max:400'],
            'model' => ['nullable', 'string', 'max:80'],
        ]);

        $priorities = [];
        $referenced = [];
        foreach ($input['priorities'] ?? [] as $priority) {
            $ids = array_values(array_unique(array_map('intval', $priority['finding_ids'] ?? [])));
            array_push($referenced, ...$ids);
            $priorities[] = [
                'title' => trim($priority['title']),
                'why' => $this->text($priority['why'] ?? null),
                'finding_ids' => $ids,
                'steps' => array_values(array_map('trim', $priority['steps'] ?? [])),
            ];
        }

        // A briefing may only point at this client's own findings.
        $own = $this->findings()->where('client_id', $client->id)->whereIn('id', $referenced)->pluck('id')->all();
        if ($foreign = array_values(array_diff(array_unique($referenced), $own))) {
            throw new AgentException('These finding ids do not belong to client '.$client->id.': '.implode(', ', $foreign).'.');
        }

        $briefing = ClientBriefing::query()->updateOrCreate(['client_id' => $client->id], [
            'api_token_id' => $token->id,
            'headline' => trim($input['headline']),
            'summary' => $this->text($input['summary'] ?? null),
            'priorities' => $priorities,
            'model' => $this->text($input['model'] ?? null),
            'language' => $this->language(),
        ]);
        $briefing->touch();

        return ['saved' => true, 'client_id' => $client->id, 'briefing' => $this->briefingPayload($briefing)];
    }

    /** Why an agent may not change this finding's status, or null if it may. */
    public function statusChangeBlocked(Finding $finding): ?string
    {
        if ($finding->status === FindingStatus::Resolved) {
            return 'The finding is resolved. If the problem comes back, vigilo reopens it on the next run.';
        }
        if ($finding->statusSetByUser()) {
            return 'An operator set this finding\'s status. An agent does not override a person\'s decision.';
        }

        return null;
    }

    /** The language agents are asked to write in. */
    public function language(): string
    {
        return (string) (config('vigilo.agent.language') ?: config('app.locale'));
    }

    private function snooze(Finding $finding, ApiToken $token, int $days, string $reason): void
    {
        if ($finding->severity === Severity::Critical && ! config('vigilo.agent.snooze_critical')) {
            throw AgentException::conflict('Critical findings cannot be snoozed by an agent. Acknowledge it instead, so it stays visible.');
        }
        $this->actions->snooze($finding, $token, $days, $reason);
    }

    private function authorize(ApiToken $token, ApiTokenScope $scope): void
    {
        if (! $token->allows($scope)) {
            throw AgentException::forbidden('This token lacks the '.$scope->value.' scope.');
        }
    }

    /**
     * Tokens are install-wide in v1, like operators and viewers. When client
     * portals restrict Client::scopeVisibleTo(), restrict tokens here too.
     *
     * @return Builder<Client>
     */
    private function clients(): Builder
    {
        return Client::query();
    }

    /** @return Builder<Finding> */
    private function findings(): Builder
    {
        return Finding::query()->whereHas('client', fn (Builder $q) => $q->whereIn('id', $this->clients()->select('id')));
    }

    private function finding(int $id): Finding
    {
        return $this->findings()->with(['client', 'analysis', 'statusEvent'])->find($id)
            ?? throw AgentException::notFound('Unknown finding id '.$id.'.');
    }

    /** @return array<string, mixed> */
    private function findingSummary(Finding $finding): array
    {
        $analysis = $finding->analysis;

        return [
            'id' => $finding->id,
            'client' => ['id' => $finding->client_id, 'name' => $finding->client?->name],
            'check' => $finding->check_key,
            'check_name' => $finding->checkLabel('en'),
            'severity' => $finding->severity->value,
            'status' => $finding->status->value,
            'status_set_by' => $finding->statusSetByUser() ? 'operator' : ($finding->statusSetByAgent() ? 'agent' : 'vigilo'),
            'platform' => $finding->platform?->value,
            'title' => $finding->title('en'),
            'first_detected_at' => $finding->first_detected_at->toIso8601String(),
            'open_since' => $finding->opened_at->toIso8601String(),
            'last_detected_at' => $finding->last_detected_at->toIso8601String(),
            'snoozed_until' => $finding->snoozed_until?->toIso8601String(),
            'seen_in_runs' => $finding->occurrences,
            'came_back' => $finding->reopen_count,
            'analysis' => $analysis ? $this->analysisPayload($analysis, $finding) : null,
            'needs_analysis' => $analysis === null || $analysis->isStaleFor($finding),
            'status_change_blocked' => $this->statusChangeBlocked($finding),
            'url' => route('findings.show', $finding),
        ];
    }

    /** @return array<string, mixed> */
    private function analysisPayload(FindingAnalysis $analysis, Finding $finding): array
    {
        return [
            'summary' => $analysis->summary,
            'likely_cause' => $analysis->likely_cause,
            'recommended_steps' => $analysis->steps ?? [],
            'confidence' => $analysis->confidence->value,
            'model' => $analysis->model,
            'updated_at' => $analysis->updated_at?->toIso8601String(),
            'stale' => $analysis->isStaleFor($finding),
        ];
    }

    /** @return array<string, mixed> */
    private function briefingPayload(ClientBriefing $briefing): array
    {
        return [
            'headline' => $briefing->headline,
            'summary' => $briefing->summary,
            'priorities' => $briefing->priorities ?? [],
            'model' => $briefing->model,
            'updated_at' => $briefing->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Evidence with English labels and formatted values, the way the finding
     * page shows it.
     *
     * @param  array<string, mixed>  $evidence
     * @return array<string, mixed>
     */
    private function evidence(array $evidence): array
    {
        $out = [];
        foreach ($evidence as $key => $value) {
            $label = __('evidence.'.$key, [], 'en');
            if (is_array($value) && ! isset($value['type'])) {
                $out[$label] = array_map(fn ($row) => is_array($row) && ! isset($row['type'])
                    ? collect($row)->mapWithKeys(fn ($cell, $column) => [__('evidence.'.$column, [], 'en') => Format::param($cell, 'en')])->all()
                    : Format::param($row, 'en'), array_values($value));
            } else {
                $out[$label] = Format::param($value, 'en');
            }
        }

        return $out;
    }

    private function text(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value === '' ? null : $value;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function validate(array $input, array $rules): array
    {
        $validator = Validator::make($input, $rules);
        if ($validator->fails()) {
            throw new AgentException(implode(' ', $validator->errors()->all()));
        }

        return $validator->validated();
    }
}
