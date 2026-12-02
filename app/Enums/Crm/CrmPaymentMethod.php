<?php

namespace App\Enums\Crm;

enum CrmPaymentMethod: string
{
    case BankTransfer = 'bank_transfer';
    case Upi = 'upi';
    case Card = 'card';
    case Cash = 'cash';
    case Cheque = 'cheque';
    case Gateway = 'gateway';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::BankTransfer => 'Bank Transfer',
            self::Upi => 'UPI',
            self::Card => 'Credit/Debit Card',
            self::Cash => 'Cash',
            self::Cheque => 'Cheque',
            self::Gateway => 'Payment Gateway',
            self::Other => 'Other',
        };
    }
}
