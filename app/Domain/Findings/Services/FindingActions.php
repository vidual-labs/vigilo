<?php

namespace App\Domain\Findings\Services;

use App\Domain\Findings\Enums\FindingEventType;
use App\Domain\Findings\Enums\FindingStatus;
use App\Models\ApiToken;
use App\Models\Finding;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * What a person — or an AI agent with a triage token — can do with a
 * finding. Every action leaves an event that names the actor; an agent's
 * action also carries its written reason.
 *
 * The rules that keep an agent from overriding a person live in
 * App\Domain\Agent\AgentToolbox::setStatus(); this class only records.
 */
class FindingActions
{
    public const SNOOZE_DAYS = [1, 7, 30];

    public function __construct(private readonly FindingReconciler $reconciler) {}

    public function acknowledge(Finding $finding, User|ApiToken $actor, ?string $reason = null): void
    {
        if (! $finding->status->isActive()) {
            return;
        }
        $finding->forceFill([
            'status' => FindingStatus::Acknowledged,
            'acknowledged_at' => now(),
            'acknowledged_by' => $actor instanceof User ? $actor->id : null,
            'snoozed_until' => null,
        ])->save();
        $this->record($finding, FindingEventType::Acknowledged, $actor, [], $reason);
    }

    public function snooze(Finding $finding, User|ApiToken $actor, int $days, ?string $reason = null): void
    {
        if (! $finding->status->isActive()) {
            return;
        }
        $until = CarbonImmutable::now()->addDays(max(1, min(90, $days)));
        $finding->forceFill(['status' => FindingStatus::Snoozed, 'snoozed_until' => $until])->save();
        $this->record($finding, FindingEventType::Snoozed, $actor, ['until' => $until->toIso8601String()], $reason);
    }

    /**
     * Manual resolve. If the problem is still there, the next run reopens
     * it — acknowledge or snooze to silence a known, ongoing problem.
     * People only: an agent never resolves.
     */
    public function resolve(Finding $finding, User $user): void
    {
        if ($finding->status === FindingStatus::Resolved) {
            return;
        }
        $finding->forceFill([
            'status' => FindingStatus::Resolved,
            'resolved_at' => now(),
            'resolved_by' => $user->id,
            'snoozed_until' => null,
        ])->save();
        $this->record($finding, FindingEventType::Resolved, $user, ['auto' => false]);
    }

    /** Back to open (undo acknowledge/snooze). */
    public function reopen(Finding $finding, User|ApiToken $actor, ?string $reason = null): void
    {
        if (! in_array($finding->status, [FindingStatus::Acknowledged, FindingStatus::Snoozed], true)) {
            return;
        }
        $from = $finding->status->value;
        $finding->forceFill(['status' => FindingStatus::Open, 'snoozed_until' => null, 'acknowledged_at' => null, 'acknowledged_by' => null])->save();
        $this->record($finding, FindingEventType::ReopenedManually, $actor, ['from' => $from], $reason);
    }

    /** @param array<string, mixed> $data */
    private function record(Finding $finding, FindingEventType $type, User|ApiToken $actor, array $data, ?string $reason = null): void
    {
        if ($reason !== null && $reason !== '') {
            $data['reason'] = $reason;
        }
        $this->reconciler->event(
            $finding,
            $type,
            data: $data,
            userId: $actor instanceof User ? $actor->id : null,
            apiTokenId: $actor instanceof ApiToken ? $actor->id : null,
        );
        $finding->unsetRelation('statusEvent');
    }
}
