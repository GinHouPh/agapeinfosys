<?php

namespace App\Models\Crm;

use App\Models\Crm\Concerns\GeneratesCrmCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmBooking extends Model
{
    use GeneratesCrmCode, HasFactory;

    protected string $crmCodeColumn = 'booking_code';

    protected string $crmCodePrefix = 'BK';

    protected $fillable = [
        'booking_code',
        'booking_page_id',
        'host_id',
        'lead_id',
        'activity_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'notes',
        'starts_at',
        'ends_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(CrmBookingPage::class, 'booking_page_id');
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(CrmLead::class, 'lead_id');
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(CrmActivity::class, 'activity_id');
    }
}
