<?php

namespace App\Enums\Crm;

enum CrmProjectStatus: string
{
    case Upcoming = 'upcoming';
    case Active = 'active';
    case OnHold = 'on_hold';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Upcoming => 'Upcoming',
            self::Active => 'Active',
            self::OnHold => 'On Hold',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active, self::Completed => 'badge--on',
            default => 'badge--off',
        };
    }
}
