<?php

namespace App\Enums\HelpDesk;

enum HdAgentAvailability: string
{
    case Active = 'active';
    case Away = 'away';
    case Unavailable = 'unavailable';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Away => 'Away',
            self::Unavailable => 'Unavailable',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'badge--on',
            self::Away => 'badge--warn',
            self::Unavailable => 'badge--off',
        };
    }
}
