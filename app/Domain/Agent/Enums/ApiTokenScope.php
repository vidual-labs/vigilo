<?php

namespace App\Domain\Agent\Enums;

/** What a token may do. Scopes build on each other in the UI, not in code: each is checked on its own. */
enum ApiTokenScope: string
{
    /** Read clients, findings, evidence and history. */
    case FindingsRead = 'findings:read';

    /** Save an analysis for a finding and a briefing for a client. */
    case FindingsAnalyze = 'findings:analyze';

    /** Acknowledge and snooze findings (never resolve; an operator's decision wins). */
    case FindingsTriage = 'findings:triage';

    public function label(): string
    {
        return match ($this) {
            self::FindingsRead => __('Read findings'),
            self::FindingsAnalyze => __('Write analyses and briefings'),
            self::FindingsTriage => __('Acknowledge and snooze findings'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::FindingsRead => __('Clients, findings, their evidence and history. No lead data: vigilo stores none.'),
            self::FindingsAnalyze => __('Explain a finding, recommend next steps, and group a client\'s findings into a briefing.'),
            self::FindingsTriage => __('Change a finding\'s status with a written reason. Never on a finding an operator has decided on, and never to "resolved".'),
        };
    }
}
