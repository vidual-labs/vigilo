<?php

namespace App\Domain\AdPlatforms\Enums;

/** Health of an ad connection or lead source as of its last fetch. */
enum ConnectionStatus: string
{
    case Unknown = 'unknown';
    case Ok = 'ok';
    case Failing = 'failing';
    case AuthFailed = 'auth_failed';
    case Disabled = 'disabled';

    public function label(): string
    {
        return match ($this) {
            self::Unknown => __('Not fetched yet'),
            self::Ok => __('OK'),
            self::Failing => __('Failing'),
            self::AuthFailed => __('Authentication failed'),
            self::Disabled => __('Disabled'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Ok => 'v-tone-emerald',
            self::Failing => 'v-tone-amber',
            self::AuthFailed => 'v-tone-rose',
            default => 'v-tone-slate',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::Ok => 'bg-emerald-500',
            self::Failing => 'bg-amber-500',
            self::AuthFailed => 'bg-rose-500',
            default => 'bg-slate-400',
        };
    }
}
