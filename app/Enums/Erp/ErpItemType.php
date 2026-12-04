<?php

namespace App\Enums\Erp;

enum ErpItemType: string
{
    case Product = 'product';
    case RawMaterial = 'raw_material';
    case Service = 'service';
    case FixedAsset = 'fixed_asset';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Product',
            self::RawMaterial => 'Raw Material',
            self::Service => 'Service',
            self::FixedAsset => 'Fixed Asset',
        };
    }
}
