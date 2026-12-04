<?php

namespace App\Models\HelpDesk;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HdHoliday extends Model
{
    use HasFactory;

    protected $table = 'hd_holidays';

    protected $fillable = [
        'holiday_list_id',
        'holiday_date',
        'description',
        'is_weekly_off',
    ];

    protected function casts(): array
    {
        return [
            'holiday_date' => 'date',
            'is_weekly_off' => 'boolean',
        ];
    }

    public function holidayList(): BelongsTo
    {
        return $this->belongsTo(HdHolidayList::class, 'holiday_list_id');
    }
}
