<?php

namespace App\Models\Erp;

use App\Models\Erp\Concerns\GeneratesErpCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpSupplier extends Model
{
    use GeneratesErpCode;

    protected string $erpCodeColumn = 'supplier_code';

    protected string $erpCodePrefix = 'SUP';

    protected $fillable = [
        'supplier_code',
        'name',
        'supplier_group',
        'email',
        'phone',
        'tax_id',
        'currency',
        'payment_terms',
        'default_payable_account_id',
        'address',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function defaultPayableAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'default_payable_account_id');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(ErpPurchaseOrder::class, 'supplier_id');
    }

    public function purchaseInvoices(): HasMany
    {
        return $this->hasMany(ErpPurchaseInvoice::class, 'supplier_id');
    }
}
