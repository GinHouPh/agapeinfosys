<?php

namespace App\Models\Erp;

use App\Enums\Erp\ErpAccountRootType;
use App\Enums\Erp\ErpAccountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ErpAccount extends Model
{
    protected $fillable = [
        'company_id',
        'parent_id',
        'account_number',
        'name',
        'root_type',
        'account_type',
        'currency',
        'is_group',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'root_type' => ErpAccountRootType::class,
            'account_type' => ErpAccountType::class,
            'is_group' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(ErpCompany::class, 'company_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function glEntries(): HasMany
    {
        return $this->hasMany(ErpGlEntry::class, 'account_id');
    }
}
