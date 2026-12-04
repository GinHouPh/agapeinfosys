<?php

namespace App\Models\HelpDesk;

use App\Enums\HelpDesk\HdSavedReplyScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HdSavedReply extends Model
{
    use HasFactory;

    protected $table = 'hd_saved_replies';

    protected $fillable = [
        'title',
        'message',
        'scope',
        'team_id',
        'user_id',
        'actions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'scope' => HdSavedReplyScope::class,
            'actions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(HdTeam::class, 'team_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
