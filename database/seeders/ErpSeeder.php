<?php

namespace Database\Seeders;

use App\Enums\Erp\ErpAccountRootType;
use App\Enums\Erp\ErpAccountType;
use App\Enums\Erp\ErpAssetStatus;
use App\Enums\Erp\ErpDocStatus;
use App\Enums\Erp\ErpItemType;
use App\Models\Erp\ErpAccount;
use App\Models\Erp\ErpAsset;
use App\Models\Erp\ErpBom;
use App\Models\Erp\ErpCompany;
use App\Models\Erp\ErpCostCenter;
use App\Models\Erp\ErpCustomer;
use App\Models\Erp\ErpFiscalYear;
use App\Models\Erp\ErpItem;
use App\Models\Erp\ErpSupplier;
use App\Models\Erp\ErpTaxTemplate;
use App\Models\Erp\ErpUom;
use App\Models\Erp\ErpWarehouse;
use Illuminate\Database\Seeder;

class ErpSeeder extends Seeder
{
    public function run(): void
    {
        $company = ErpCompany::query()->firstOrCreate(
            ['abbr' => 'AIPL'],
            [
                'name' => 'Agape Infosys Pvt Ltd',
                'default_currency' => 'INR',
                'country' => 'India',
                'email' => 'accounts@agapeinfosys.com',
                'is_default' => true,
                'is_active' => true,
            ],
        );

        ErpFiscalYear::query()->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'FY 2026-27'],
            [
                'start_date' => '2026-04-01',
                'end_date' => '2027-03-31',
                'is_default' => true,
            ],
        );

        ErpCostCenter::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'MAIN'],
            ['name' => 'Main Cost Center'],
        );

        $unitUom = ErpUom::query()->firstOrCreate(['abbreviation' => 'Nos'], ['name' => 'Unit', 'must_be_whole_number' => true]);
        ErpUom::query()->firstOrCreate(['abbreviation' => 'Hrs'], ['name' => 'Hours']);
        ErpUom::query()->firstOrCreate(['abbreviation' => 'Kg'], ['name' => 'Kilogram']);

        $accountsSpec = [
            ['number' => '1000', 'name' => 'Application of Funds (Assets)', 'root' => ErpAccountRootType::Asset, 'type' => ErpAccountType::General, 'group' => true],
            ['number' => '1110', 'name' => 'Cash In Hand', 'root' => ErpAccountRootType::Asset, 'type' => ErpAccountType::Cash, 'group' => false],
            ['number' => '1120', 'name' => 'HDFC Bank', 'root' => ErpAccountRootType::Asset, 'type' => ErpAccountType::Bank, 'group' => false],
            ['number' => '1200', 'name' => 'Accounts Receivable', 'root' => ErpAccountRootType::Asset, 'type' => ErpAccountType::Receivable, 'group' => false],
            ['number' => '1300', 'name' => 'Stock In Hand', 'root' => ErpAccountRootType::Asset, 'type' => ErpAccountType::Stock, 'group' => false],
            ['number' => '1400', 'name' => 'Input GST Tax', 'root' => ErpAccountRootType::Asset, 'type' => ErpAccountType::Tax, 'group' => false],
            ['number' => '1500', 'name' => 'IT & Office Equipment', 'root' => ErpAccountRootType::Asset, 'type' => ErpAccountType::FixedAsset, 'group' => false],
            ['number' => '1590', 'name' => 'Accumulated Depreciation', 'root' => ErpAccountRootType::Asset, 'type' => ErpAccountType::AccumulatedDepreciation, 'group' => false],
            ['number' => '2100', 'name' => 'Accounts Payable', 'root' => ErpAccountRootType::Liability, 'type' => ErpAccountType::Payable, 'group' => false],
            ['number' => '2200', 'name' => 'Output GST Tax', 'root' => ErpAccountRootType::Liability, 'type' => ErpAccountType::Tax, 'group' => false],
            ['number' => '3100', 'name' => 'Share Capital', 'root' => ErpAccountRootType::Equity, 'type' => ErpAccountType::Equity, 'group' => false],
            ['number' => '4100', 'name' => 'Sales Revenue', 'root' => ErpAccountRootType::Income, 'type' => ErpAccountType::Income, 'group' => false],
            ['number' => '4200', 'name' => 'Consultancy & Service Revenue', 'root' => ErpAccountRootType::Income, 'type' => ErpAccountType::Income, 'group' => false],
            ['number' => '5100', 'name' => 'Cost of Goods Sold', 'root' => ErpAccountRootType::Expense, 'type' => ErpAccountType::CostOfGoodsSold, 'group' => false],
            ['number' => '5200', 'name' => 'Operating Expenses', 'root' => ErpAccountRootType::Expense, 'type' => ErpAccountType::Expense, 'group' => false],
            ['number' => '5300', 'name' => 'Depreciation Expense', 'root' => ErpAccountRootType::Expense, 'type' => ErpAccountType::Depreciation, 'group' => false],
            ['number' => '5400', 'name' => 'Stock Adjustment', 'root' => ErpAccountRootType::Expense, 'type' => ErpAccountType::Expense, 'group' => false],
        ];

        $accounts = [];
        foreach ($accountsSpec as $spec) {
            $accounts[$spec['name']] = ErpAccount::query()->firstOrCreate(
                ['company_id' => $company->id, 'name' => $spec['name']],
                [
                    'account_number' => $spec['number'],
                    'root_type' => $spec['root'],
                    'account_type' => $spec['type'],
                    'currency' => $company->default_currency,
                    'is_group' => $spec['group'],
                ],
            );
        }

        $company->update([
            'default_receivable_account_id' => $accounts['Accounts Receivable']->id,
            'default_payable_account_id' => $accounts['Accounts Payable']->id,
            'default_income_account_id' => $accounts['Sales Revenue']->id,
            'default_expense_account_id' => $accounts['Operating Expenses']->id,
            'default_inventory_account_id' => $accounts['Stock In Hand']->id,
            'stock_adjustment_account_id' => $accounts['Stock Adjustment']->id,
            'default_bank_account_id' => $accounts['HDFC Bank']->id,
            'default_cash_account_id' => $accounts['Cash In Hand']->id,
        ]);

        ErpTaxTemplate::query()->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'GST 18% (Sales)'],
            ['type' => 'sales', 'rate' => 18, 'account_id' => $accounts['Output GST Tax']->id, 'is_default' => true],
        );

        ErpTaxTemplate::query()->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'GST 18% (Purchase)'],
            ['type' => 'purchase', 'rate' => 18, 'account_id' => $accounts['Input GST Tax']->id, 'is_default' => true],
        );

        $mainWh = ErpWarehouse::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'WH-MAIN'],
            ['name' => 'Main Store', 'account_id' => $accounts['Stock In Hand']->id],
        );
        ErpWarehouse::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'WH-RAW'],
            ['name' => 'Raw Materials Store', 'account_id' => $accounts['Stock In Hand']->id],
        );
        ErpWarehouse::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'WH-FIN'],
            ['name' => 'Finished Goods Store', 'account_id' => $accounts['Stock In Hand']->id],
        );

        $serverItem = ErpItem::query()->firstOrCreate(
            ['item_code' => 'ITEM-0001'],
            [
                'name' => 'Enterprise Server Unit',
                'item_group' => 'Hardware',
                'item_type' => ErpItemType::Product,
                'uom_id' => $unitUom->id,
                'default_warehouse_id' => $mainWh->id,
                'income_account_id' => $accounts['Sales Revenue']->id,
                'expense_account_id' => $accounts['Cost of Goods Sold']->id,
                'is_stock_item' => true,
                'standard_rate' => 85000,
                'valuation_rate' => 65000,
            ],
        );

        $ssdItem = ErpItem::query()->firstOrCreate(
            ['item_code' => 'ITEM-0002'],
            [
                'name' => 'NVMe SSD 1TB',
                'item_group' => 'Components',
                'item_type' => ErpItemType::RawMaterial,
                'uom_id' => $unitUom->id,
                'default_warehouse_id' => $mainWh->id,
                'income_account_id' => $accounts['Sales Revenue']->id,
                'expense_account_id' => $accounts['Operating Expenses']->id,
                'is_stock_item' => true,
                'standard_rate' => 7500,
                'valuation_rate' => 6000,
            ],
        );

        ErpCustomer::query()->firstOrCreate(
            ['customer_code' => 'CUST-0001'],
            [
                'name' => 'Acme Tech Solutions',
                'customer_group' => 'Enterprise',
                'territory' => 'India',
                'email' => 'billing@acmetech.example',
                'currency' => 'INR',
                'default_receivable_account_id' => $accounts['Accounts Receivable']->id,
            ],
        );

        ErpSupplier::query()->firstOrCreate(
            ['supplier_code' => 'SUP-0001'],
            [
                'name' => 'Global Hardware Distributors',
                'supplier_group' => 'Hardware',
                'email' => 'orders@globalhw.example',
                'currency' => 'INR',
                'default_payable_account_id' => $accounts['Accounts Payable']->id,
            ],
        );

        if (! ErpBom::query()->where('item_id', $serverItem->id)->exists()) {
            $bom = ErpBom::query()->create([
                'bom_number' => 'BOM-0001',
                'company_id' => $company->id,
                'item_id' => $serverItem->id,
                'quantity' => 1,
                'total_cost' => 12000,
                'is_default' => true,
                'status' => ErpDocStatus::Submitted,
                'submitted_at' => now(),
            ]);

            $bom->items()->create([
                'item_id' => $ssdItem->id,
                'qty' => 2,
                'rate' => 6000,
                'amount' => 12000,
            ]);
        }

        ErpAsset::query()->firstOrCreate(
            ['asset_code' => 'AST-0001'],
            [
                'name' => 'MacBook Pro M4 Workstation',
                'category' => 'IT Equipment',
                'company_id' => $company->id,
                'asset_account_id' => $accounts['IT & Office Equipment']->id,
                'depreciation_expense_account_id' => $accounts['Depreciation Expense']->id,
                'accumulated_depreciation_account_id' => $accounts['Accumulated Depreciation']->id,
                'purchase_date' => '2026-04-01',
                'gross_purchase_amount' => 180000,
                'accumulated_depreciation' => 0,
                'current_value' => 180000,
                'depreciation_method' => 'straight_line',
                'useful_life_months' => 36,
                'status' => ErpAssetStatus::Submitted,
            ],
        );
    }
}
