<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrmAutomationRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'trigger_event',
        'is_active',
        'config',
        'last_triggered_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'config' => 'array',
            'last_triggered_at' => 'datetime',
        ];
    }
}
