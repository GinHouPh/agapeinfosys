<?php

namespace App\Models\HelpDesk;

use App\Enums\Crm\CrmPriority;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HdTicketTemplate extends Model
{
    use HasFactory;

    protected $table = 'hd_ticket_templates';

    protected $fillable = [
        'name',
        'slug',
        'about',
        'description_template',
        'ticket_type_id',
        'default_priority',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_priority' => CrmPriority::class,
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(HdTicketType::class, 'ticket_type_id');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(HdTicketTemplateField::class, 'template_id')->orderBy('sort_order');
    }
}
