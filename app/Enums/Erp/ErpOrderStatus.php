<?php

namespace App\Enums\Erp;

enum ErpOrderStatus: string
{
    case Draft = 'draft';
    case ToDeliverAndBill = 'to_deliver_and_bill';
    case ToBill = 'to_bill';
    case ToDeliver = 'to_deliver';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::ToDeliverAndBill => 'To Deliver & Bill',
            self::ToBill => 'To Bill',
            self::ToDeliver => 'To Deliver',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Completed, self::ToBill, self::ToDeliver => 'badge--on',
            default => 'badge--off',
        };
    }
}
