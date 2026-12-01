<?php

namespace App\Domain\Findings\Enums;

enum FindingEventType: string
{
    case Opened = 'opened';
    case Reopened = 'reopened';
    case Escalated = 'escalated';
    case Deescalated = 'deescalated';
    case Acknowledged = 'acknowledged';
    case Snoozed = 'snoozed';
    case Unsnoozed = 'unsnoozed';
    /** Someone undid an acknowledgement or a snooze. */
    case ReopenedManually = 'reopened_manual';
    case Resolved = 'resolved';
    case Notified = 'notified';
    /** An AI agent saved or replaced its analysis. */
    case Analyzed = 'analyzed';

    /**
     * Events that put a finding into a status. The latest one tells who
     * decided on the current status (see Finding::statusEvent()).
     *
     * @return list<string>
     */
    public static function statusChangingValues(): array
    {
        return [
            self::Opened->value, self::Reopened->value, self::Acknowledged->value, self::Snoozed->value,
            self::Unsnoozed->value, self::ReopenedManually->value, self::Resolved->value,
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::Opened => __('Detected'),
            self::Reopened => __('Detected again'),
            self::Escalated => __('Severity raised'),
            self::Deescalated => __('Severity lowered'),
            self::Acknowledged => __('Acknowledged'),
            self::Snoozed => __('Snoozed'),
            self::Unsnoozed => __('Snooze ended'),
            self::ReopenedManually => __('Reopened'),
            self::Resolved => __('Resolved'),
            self::Notified => __('Notification sent'),
            self::Analyzed => __('AI analysis saved'),
        };
    }
}
