<?php

namespace App\Models\Erp;

use App\Enums\Erp\ErpDocStatus;
use App\Enums\Erp\ErpStockEntryPurpose;
use App\Models\Erp\Concerns\GeneratesErpCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpStockEntry extends Model
{
    use GeneratesErpCode;

    protected string $erpCodeColumn = 'entry_number';

    protected string $erpCodePrefix = 'STE';

    protected $attributes = [
        'status' => 'draft',
    ];

    protected $fillable = [
        'entry_number',
        'company_id',
        'purpose',
        'posting_date',
        'from_warehouse_id',
        'to_warehouse_id',
        'total_incoming_value',
        'total_outgoing_value',
        'status',
        'remarks',
        'submitted_at',
        'cancelled_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'purpose' => ErpStockEntryPurpose::class,
            'posting_date' => 'date',
            'total_incoming_value' => 'decimal:2',
            'total_outgoing_value' => 'decimal:2',
            'status' => ErpDocStatus::class,
            'submitted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(ErpCompany::class, 'company_id');
    }

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(ErpWarehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(ErpWarehouse::class, 'to_warehouse_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ErpStockEntryItem::class, 'stock_entry_id')->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
