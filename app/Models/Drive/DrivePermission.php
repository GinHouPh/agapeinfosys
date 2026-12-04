<?php

namespace App\Models\Drive;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrivePermission extends Model
{
    protected $fillable = [
        'drive_item_id',
        'user_id',
        'drive_team_id',
        'granted_by',
        'can_read',
        'can_comment',
        'can_write',
        'can_upload',
        'can_share',
    ];

    protected function casts(): array
    {
        return [
            'can_read' => 'boolean',
            'can_comment' => 'boolean',
            'can_write' => 'boolean',
            'can_upload' => 'boolean',
            'can_share' => 'boolean',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(DriveItem::class, 'drive_item_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(DriveTeam::class, 'drive_team_id');
    }

    public function granter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
