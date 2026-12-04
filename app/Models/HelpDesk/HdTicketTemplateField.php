<?php

namespace App\Models\HelpDesk;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HdTicketTemplateField extends Model
{
    use HasFactory;

    protected $table = 'hd_ticket_template_fields';

    protected $fillable = [
        'template_id',
        'field_key',
        'label',
        'field_type',
        'options',
        'placeholder',
        'is_required',
        'visible_to',
        'editable_after_creation',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_required' => 'boolean',
            'editable_after_creation' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(HdTicketTemplate::class, 'template_id');
    }
}
