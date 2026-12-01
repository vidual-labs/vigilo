<?php

namespace App\Domain\Agent\Enums;

/** How sure the agent says it is about an analysis. */
enum Confidence: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return match ($this) {
            self::Low => __('Low confidence'),
            self::Medium => __('Medium confidence'),
            self::High => __('High confidence'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Low => 'v-tone-slate',
            self::Medium => 'v-tone-sky',
            self::High => 'v-tone-emerald',
        };
    }
}
