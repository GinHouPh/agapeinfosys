<?php

namespace App\Enums\Erp;

enum ErpAccountType: string
{
    case General = 'general';
    case Receivable = 'receivable';
    case Payable = 'payable';
    case Bank = 'bank';
    case Cash = 'cash';
    case Stock = 'stock';
    case Tax = 'tax';
    case CostOfGoodsSold = 'cost_of_goods_sold';
    case FixedAsset = 'fixed_asset';
    case AccumulatedDepreciation = 'accumulated_depreciation';
    case Depreciation = 'depreciation';
    case Income = 'income';
    case Expense = 'expense';
    case Equity = 'equity';

    public function label(): string
    {
        return match ($this) {
            self::General => 'General',
            self::Receivable => 'Receivable',
            self::Payable => 'Payable',
            self::Bank => 'Bank',
            self::Cash => 'Cash',
            self::Stock => 'Stock',
            self::Tax => 'Tax',
            self::CostOfGoodsSold => 'Cost of Goods Sold',
            self::FixedAsset => 'Fixed Asset',
            self::AccumulatedDepreciation => 'Accumulated Depreciation',
            self::Depreciation => 'Depreciation',
            self::Income => 'Income',
            self::Expense => 'Expense',
            self::Equity => 'Equity',
        };
    }
}
