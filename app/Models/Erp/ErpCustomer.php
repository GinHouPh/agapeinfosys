<?php

namespace App\Models\Erp;

use App\Models\Crm\CrmCompany;
use App\Models\Erp\Concerns\GeneratesErpCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpCustomer extends Model
{
    use GeneratesErpCode;

    protected string $erpCodeColumn = 'customer_code';

    protected string $erpCodePrefix = 'CUST';

    protected $fillable = [
        'customer_code',
        'name',
        'customer_group',
        'territory',
        'email',
        'phone',
        'tax_id',
        'currency',
        'credit_limit',
        'payment_terms',
        'default_receivable_account_id',
        'crm_company_id',
        'address',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'credit_limit' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function defaultReceivableAccount(): BelongsTo
    {
        return $this->belongsTo(ErpAccount::class, 'default_receivable_account_id');
    }

    public function crmCompany(): BelongsTo
    {
        return $this->belongsTo(CrmCompany::class, 'crm_company_id');
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(ErpSalesOrder::class, 'customer_id');
    }

    public function salesInvoices(): HasMany
    {
        return $this->hasMany(ErpSalesInvoice::class, 'customer_id');
    }
}
