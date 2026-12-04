<?php

namespace App\Models\HelpDesk;

use App\Models\Crm\CrmTicketReply;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HdReplyReaction extends Model
{
    use HasFactory;

    protected $table = 'hd_reply_reactions';

    public const PRESET_EMOJIS = ['👍', '👎', '❤️', '🎉', '👀', '✅'];

    protected $fillable = [
        'reply_id',
        'user_id',
        'emoji',
    ];

    public function reply(): BelongsTo
    {
        return $this->belongsTo(CrmTicketReply::class, 'reply_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
