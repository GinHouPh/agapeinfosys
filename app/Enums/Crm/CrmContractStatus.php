<?php

namespace App\Enums\Crm;

enum CrmContractStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Active = 'active';
    case Expired = 'expired';
    case Terminated = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingApproval => 'Pending Approval',
            self::Active => 'Active',
            self::Expired => 'Expired',
            self::Terminated => 'Terminated',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'badge--on',
            default => 'badge--off',
        };
    }
}
