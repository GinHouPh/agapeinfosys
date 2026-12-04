<?php

namespace App\Models\HelpDesk;

use App\Enums\Crm\CrmPriority;
use App\Models\Crm\CrmTicket;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HdTicketType extends Model
{
    use HasFactory;

    protected $table = 'hd_ticket_types';

    protected $fillable = [
        'name',
        'slug',
        'default_priority',
        'description',
        'is_system',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_priority' => CrmPriority::class,
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(CrmTicket::class, 'ticket_type_id');
    }
}
