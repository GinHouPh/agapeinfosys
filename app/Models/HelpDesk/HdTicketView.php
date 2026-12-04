<?php

namespace App\Models\HelpDesk;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HdTicketView extends Model
{
    use HasFactory;

    protected $table = 'hd_ticket_views';

    protected $fillable = [
        'label',
        'slug',
        'icon',
        'user_id',
        'is_default',
        'is_pinned',
        'is_public',
        'filters',
        'order_by',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_pinned' => 'boolean',
            'is_public' => 'boolean',
            'filters' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
