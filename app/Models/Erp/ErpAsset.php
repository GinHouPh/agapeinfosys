<?php

namespace App\Models\Erp;

use App\Enums\Erp\ErpAssetStatus;
use App\Models\Erp\Concerns\GeneratesErpCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpAsset extends Model
{
    use GeneratesErpCode;

    protected string $erpCodeColumn = 'asset_code';

    protected string $erpCodePrefix = 'AST';

    protected $attributes = [
        'status' => 'draft',
    ];

    protected $fillable = [
        'asset_code',
        'name',
        'category',
        'company_id',
        'item_id',
        'warehouse_id',
        'asset_account_id',
        'depreciation_expense_account_id',
        'accumulated_depreciation_account_id',
        'purchase_date',
        'available_for_use_date',
        'gross_purchase_amount',
        'accumulated_depreciation',
        'current_value',
        'depreciation_method',
        'useful_life_months',
        'status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'available_for_use_date' => 'date',
            'gross_purchase_amount' => 'decimal:2',
            'accumulated_depreciation' => 'decimal:2',
            'current_value' => 'decimal:2',
            'status' => ErpAssetStatus::class,
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(ErpCompany::class, 'company_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ErpItem::class, 'item_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(ErpWarehouse::class, 'warehouse_id');
    }

    public function assetAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'asset_account_id');
    }

    public function depreciationExpenseAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'depreciation_expense_account_id');
    }

    public function accumulatedDepreciationAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'accumulated_depreciation_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
