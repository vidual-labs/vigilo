<?php

namespace App\Domain\Findings\Enums;

enum Severity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Critical = 'critical';

    public function rank(): int
    {
        return match ($this) {
            self::Info => 1,
            self::Warning => 2,
            self::Critical => 3,
        };
    }

    public function isWorseThan(self $other): bool
    {
        return $this->rank() > $other->rank();
    }

    public static function worst(self ...$severities): self
    {
        $worst = self::Info;
        foreach ($severities as $severity) {
            if ($severity->isWorseThan($worst)) {
                $worst = $severity;
            }
        }

        return $worst;
    }

    public function label(): string
    {
        return match ($this) {
            self::Info => __('Info'),
            self::Warning => __('Warning'),
            self::Critical => __('Critical'),
        };
    }

    /** Tone utility for the severity pill (see resources/css/app.css). */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Info => 'v-tone-sky',
            self::Warning => 'v-tone-amber',
            self::Critical => 'v-tone-rose',
        };
    }

    /** Solid colour for dots, the row marker and KPI bars. */
    public function dotClasses(): string
    {
        return match ($this) {
            self::Info => 'bg-sky-500',
            self::Warning => 'bg-amber-500',
            self::Critical => 'bg-rose-500',
        };
    }

    /** Tone name of the matching KPI card. */
    public function tone(): string
    {
        return match ($this) {
            self::Info => 'sky',
            self::Warning => 'amber',
            self::Critical => 'rose',
        };
    }

    /** @return list<string> values ordered critical first */
    public static function orderedValues(): array
    {
        return [self::Critical->value, self::Warning->value, self::Info->value];
    }
}
