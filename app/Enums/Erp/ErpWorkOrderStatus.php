<?php

namespace App\Enums\Erp;

enum ErpWorkOrderStatus: string
{
    case Draft = 'draft';
    case NotStarted = 'not_started';
    case InProcess = 'in_process';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::NotStarted => 'Not Started',
            self::InProcess => 'In Process',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Completed, self::InProcess => 'badge--on',
            default => 'badge--off',
        };
    }
}
