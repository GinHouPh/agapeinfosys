<?php

namespace App\Models\Drive;

use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContract;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmProject;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class DriveCrmLink extends Model
{
    public $timestamps = false;

    public const LINKABLE_TYPES = [
        'company' => CrmCompany::class,
        'project' => CrmProject::class,
        'deal' => CrmDeal::class,
        'contract' => CrmContract::class,
    ];

    protected $fillable = [
        'drive_item_id',
        'linkable_type',
        'linkable_id',
        'linked_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'linkable_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(DriveItem::class, 'drive_item_id');
    }

    public function linker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'linked_by');
    }

    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }
}
