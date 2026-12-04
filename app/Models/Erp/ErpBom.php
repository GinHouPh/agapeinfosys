<?php

namespace App\Models\Erp;

use App\Enums\Erp\ErpDocStatus;
use App\Models\Erp\Concerns\GeneratesErpCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpBom extends Model
{
    use GeneratesErpCode;

    protected string $erpCodeColumn = 'bom_number';

    protected string $erpCodePrefix = 'BOM';

    protected $attributes = [
        'status' => 'draft',
    ];

    protected $fillable = [
        'bom_number',
        'company_id',
        'item_id',
        'quantity',
        'total_cost',
        'is_default',
        'is_active',
        'status',
        'remarks',
        'submitted_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'total_cost' => 'decimal:2',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'status' => ErpDocStatus::class,
            'submitted_at' => 'datetime',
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

    public function items(): HasMany
    {
        return $this->hasMany(ErpBomItem::class, 'bom_id')->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
