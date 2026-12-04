<?php

namespace App\Enums\Erp;

enum ErpStockEntryPurpose: string
{
    case MaterialReceipt = 'material_receipt';
    case MaterialIssue = 'material_issue';
    case MaterialTransfer = 'material_transfer';
    case Manufacture = 'manufacture';

    public function label(): string
    {
        return match ($this) {
            self::MaterialReceipt => 'Material Receipt',
            self::MaterialIssue => 'Material Issue',
            self::MaterialTransfer => 'Material Transfer',
            self::Manufacture => 'Manufacture',
        };
    }
}
