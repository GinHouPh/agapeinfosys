<?php

namespace App\Enums\Erp;

enum ErpAssetStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case PartiallyDepreciated = 'partially_depreciated';
    case FullyDepreciated = 'fully_depreciated';
    case Disposed = 'disposed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Submitted',
            self::PartiallyDepreciated => 'Partially Depreciated',
            self::FullyDepreciated => 'Fully Depreciated',
            self::Disposed => 'Disposed',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Submitted, self::PartiallyDepreciated => 'badge--on',
            default => 'badge--off',
        };
    }
}
