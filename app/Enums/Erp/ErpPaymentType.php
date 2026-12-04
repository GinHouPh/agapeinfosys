<?php

namespace App\Enums\Erp;

enum ErpPaymentType: string
{
    case Receive = 'receive';
    case Pay = 'pay';
    case InternalTransfer = 'internal_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Receive => 'Receive',
            self::Pay => 'Pay',
            self::InternalTransfer => 'Internal Transfer',
        };
    }
}
