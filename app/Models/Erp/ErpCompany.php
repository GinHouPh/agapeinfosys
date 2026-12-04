<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpCompany extends Model
{
    protected $fillable = [
        'name',
        'abbr',
        'default_currency',
        'country',
        'tax_id',
        'email',
        'phone',
        'address',
        'default_receivable_account_id',
        'default_payable_account_id',
        'default_income_account_id',
        'default_expense_account_id',
        'default_inventory_account_id',
        'stock_adjustment_account_id',
        'default_bank_account_id',
        'default_cash_account_id',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function fiscalYears(): HasMany
    {
        return $this->hasMany(ErpFiscalYear::class, 'company_id');
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(ErpAccount::class, 'company_id');
    }

    public function costCenters(): HasMany
    {
        return $this->hasMany(ErpCostCenter::class, 'company_id');
    }

    public function warehouses(): HasMany
    {
        return $this->hasMany(ErpWarehouse::class, 'company_id');
    }

    public function defaultReceivableAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'default_receivable_account_id');
    }

    public function defaultPayableAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'default_payable_account_id');
    }

    public function defaultIncomeAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'default_income_account_id');
    }

    public function defaultExpenseAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'default_expense_account_id');
    }

    public function defaultInventoryAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'default_inventory_account_id');
    }

    public function stockAdjustmentAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'stock_adjustment_account_id');
    }

    public function defaultBankAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'default_bank_account_id');
    }

    public function defaultCashAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'default_cash_account_id');
    }
}
