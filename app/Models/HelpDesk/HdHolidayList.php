<?php

namespace App\Models\HelpDesk;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HdHolidayList extends Model
{
    use HasFactory;

    protected $table = 'hd_holiday_lists';

    protected $fillable = [
        'name',
        'from_date',
        'to_date',
        'weekly_off',
        'color',
    ];

    protected function casts(): array
    {
        return [
            'from_date' => 'date',
            'to_date' => 'date',
        ];
    }

    public function holidays(): HasMany
    {
        return $this->hasMany(HdHoliday::class, 'holiday_list_id')->orderBy('holiday_date');
    }
}
