<?php

namespace App\Models\Erp;

use App\Enums\Erp\ErpItemType;
use App\Models\Erp\Concerns\GeneratesErpCode;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpItem extends Model
{
    use GeneratesErpCode;

    protected string $erpCodeColumn = 'item_code';

    protected string $erpCodePrefix = 'ITEM';

    protected $fillable = [
        'item_code',
        'name',
        'item_group',
        'item_type',
        'uom_id',
        'default_warehouse_id',
        'income_account_id',
        'expense_account_id',
        'linked_product_id',
        'is_stock_item',
        'standard_rate',
        'valuation_rate',
        'reorder_level',
        'reorder_qty',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'item_type' => ErpItemType::class,
            'is_stock_item' => 'boolean',
            'standard_rate' => 'decimal:2',
            'valuation_rate' => 'decimal:2',
            'reorder_level' => 'decimal:3',
            'reorder_qty' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(ErpUom::class, 'uom_id');
    }

    public function defaultWarehouse(): BelongsTo
    {
        return $this->belongsTo(ErpWarehouse::class, 'default_warehouse_id');
    }

    public function incomeAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'income_account_id');
    }

    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'expense_account_id');
    }

    public function linkedProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'linked_product_id');
    }

    public function bins(): HasMany
    {
        return $this->hasMany(ErpStockBin::class, 'item_id');
    }

    public function stockLedgerEntries(): HasMany
    {
        return $this->hasMany(ErpStockLedgerEntry::class, 'item_id');
    }
}
