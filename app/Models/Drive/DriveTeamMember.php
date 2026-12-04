<?php

namespace App\Models\Drive;

use App\Enums\Drive\DriveTeamRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriveTeamMember extends Model
{
    protected $fillable = [
        'drive_team_id',
        'user_id',
        'role',
    ];

    protected function casts(): array
    {
        return [
            'role' => DriveTeamRole::class,
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(DriveTeam::class, 'drive_team_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
