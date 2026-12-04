<?php

namespace App\Models\Erp;

use App\Enums\Erp\ErpDocStatus;
use App\Models\Erp\Concerns\GeneratesErpCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpDeliveryNote extends Model
{
    use GeneratesErpCode;

    protected string $erpCodeColumn = 'note_number';

    protected string $erpCodePrefix = 'DN';

    protected $attributes = [
        'status' => 'draft',
    ];

    protected $fillable = [
        'note_number',
        'company_id',
        'customer_id',
        'sales_order_id',
        'posting_date',
        'grand_total',
        'status',
        'remarks',
        'submitted_at',
        'cancelled_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'posting_date' => 'date',
            'grand_total' => 'decimal:2',
            'status' => ErpDocStatus::class,
            'submitted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(ErpCompany::class, 'company_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(ErpCustomer::class, 'customer_id');
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(ErpSalesOrder::class, 'sales_order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ErpDeliveryNoteItem::class, 'delivery_note_id')->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
