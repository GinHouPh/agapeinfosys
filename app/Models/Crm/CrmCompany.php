<?php

namespace App\Models\Crm;

use App\Models\Crm\Concerns\GeneratesCrmCode;
use App\Models\Crm\Concerns\HasCrmNotes;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmCompany extends Model
{
    use GeneratesCrmCode, HasCrmNotes, HasFactory, SoftDeletes;

    protected string $crmCodeColumn = 'company_code';

    protected string $crmCodePrefix = 'CMP';

    protected $fillable = [
        'company_code',
        'name',
        'legal_name',
        'industry',
        'company_type',
        'status',
        'email',
        'phone',
        'website',
        'gstin',
        'pan',
        'billing_address',
        'city',
        'state',
        'country',
        'postal_code',
        'annual_revenue',
        'employee_count',
        'account_manager_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'annual_revenue' => 'decimal:2',
            'employee_count' => 'integer',
        ];
    }

    public function accountManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_manager_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(CrmContact::class, 'company_id');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(CrmDeal::class, 'company_id');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(CrmQuotation::class, 'company_id');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(CrmProposal::class, 'company_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(CrmContract::class, 'company_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(CrmProject::class, 'company_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(CrmInvoice::class, 'company_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(CrmTicket::class, 'company_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CrmDocument::class, 'company_id');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(CrmActivity::class, 'subject');
    }

    public function communications(): MorphMany
    {
        return $this->morphMany(CrmCommunication::class, 'subject');
    }
}
