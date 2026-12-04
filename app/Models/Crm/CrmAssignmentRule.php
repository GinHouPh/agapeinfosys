<?php

namespace App\Models\Crm;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmAssignmentRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'target_type',
        'strategy',
        'user_ids',
        'last_assigned_user_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'user_ids' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function lastAssignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_assigned_user_id');
    }
}
