<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class ErpUom extends Model
{
    protected $fillable = [
        'name',
        'abbreviation',
        'must_be_whole_number',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'must_be_whole_number' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
