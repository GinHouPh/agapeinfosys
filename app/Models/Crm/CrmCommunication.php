<?php

namespace App\Models\Crm;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CrmCommunication extends Model
{
    use HasFactory;

    protected $fillable = [
        'channel',
        'direction',
        'subject',
        'body',
        'recipient_email',
        'recipient_phone',
        'subject_type',
        'subject_id',
        'sent_by',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function subjectRecord(): MorphTo
    {
        return $this->morphTo('subject');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
