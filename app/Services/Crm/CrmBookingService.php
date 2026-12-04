<?php

namespace App\Services\Crm;

use App\Enums\Crm\CrmActivityStatus;
use App\Enums\Crm\CrmActivityType;
use App\Enums\Crm\CrmLeadStatus;
use App\Enums\Crm\CrmPriority;
use App\Models\Crm\CrmActivity;
use App\Models\Crm\CrmBooking;
use App\Models\Crm\CrmBookingPage;
use App\Models\Crm\CrmLead;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CrmBookingService
{
    public function __construct(private readonly CrmAutomationService $automation) {}

    /**
     * Return available ISO slot start times for a given date (YYYY-MM-DD).
     *
     * @return list<array{start: string, label: string}>
     */
    public function availableSlotsForDate(CrmBookingPage $page, string $date): array
    {
        $day = Carbon::parse($date)->startOfDay();
        if ($day->lt(now()->startOfDay())) {
            return [];
        }

        $weekday = strtolower($day->format('l'));
        $hours = $page->working_hours[$weekday] ?? null;

        if (! is_array($hours) || empty($hours['enabled']) || empty($hours['start']) || empty($hours['end'])) {
            return [];
        }

        $windowStart = Carbon::parse("{$date} {$hours['start']}");
        $windowEnd = Carbon::parse("{$date} {$hours['end']}");
        $duration = $page->duration_minutes;
        $step = $duration + $page->buffer_minutes;

        $busyBookings = CrmBooking::query()
            ->where('host_id', $page->host_id)
            ->where('status', 'confirmed')
            ->whereBetween('starts_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
            ->get(['starts_at', 'ends_at']);

        $slots = [];
        $cursor = $windowStart->copy();

        while ($cursor->copy()->addMinutes($duration)->lte($windowEnd)) {
            $slotEnd = $cursor->copy()->addMinutes($duration);

            if ($cursor->gt(now()->addMinutes(15))) {
                $overlaps = $busyBookings->contains(function (CrmBooking $booking) use ($cursor, $slotEnd): bool {
                    return $cursor->lt($booking->ends_at) && $slotEnd->gt($booking->starts_at);
                });

                if (! $overlaps) {
                    $slots[] = [
                        'start' => $cursor->toIso8601String(),
                        'label' => $cursor->format('H:i').' – '.$slotEnd->format('H:i'),
                    ];
                }
            }

            $cursor->addMinutes($step);
        }

        return $slots;
    }

    /**
     * @param  array{guest_name: string, guest_email: string, guest_phone?: ?string, notes?: ?string, starts_at: string}  $payload
     */
    public function reserve(CrmBookingPage $page, array $payload): CrmBooking
    {
        $startsAt = Carbon::parse($payload['starts_at']);
        $endsAt = $startsAt->copy()->addMinutes($page->duration_minutes);

        return DB::transaction(function () use ($page, $payload, $startsAt, $endsAt): CrmBooking {
            $conflict = CrmBooking::query()
                ->where('host_id', $page->host_id)
                ->where('status', 'confirmed')
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)
                ->exists();

            if ($conflict) {
                throw new \RuntimeException('That time slot was just booked. Please pick another.');
            }

            $lead = CrmLead::query()->where('email', $payload['guest_email'])->first();
            if (! $lead) {
                $parts = preg_split('/\s+/', trim($payload['guest_name']), 2);
                $lead = CrmLead::query()->create([
                    'first_name' => $parts[0] ?: 'Guest',
                    'last_name' => $parts[1] ?? null,
                    'email' => $payload['guest_email'],
                    'phone' => $payload['guest_phone'] ?? null,
                    'source' => 'booking_page',
                    'source_details' => $page->title,
                    'status' => CrmLeadStatus::New,
                    'priority' => CrmPriority::High,
                    'score' => 50,
                    'assigned_to' => $page->host_id,
                    'requirements' => $payload['notes'] ?? null,
                ]);
                $this->automation->handleLeadCreated($lead);
            }

            $activity = CrmActivity::query()->create([
                'subject' => "Consultation: {$payload['guest_name']} ({$page->title})",
                'type' => CrmActivityType::Consultation,
                'status' => CrmActivityStatus::NotStarted,
                'priority' => CrmPriority::High,
                'start_at' => $startsAt,
                'due_at' => $endsAt,
                'description' => $payload['notes'] ?? null,
                'subject_type' => CrmLead::class,
                'subject_id' => $lead->id,
                'assigned_to' => $page->host_id,
            ]);

            return CrmBooking::query()->create([
                'booking_page_id' => $page->id,
                'host_id' => $page->host_id,
                'lead_id' => $lead->id,
                'activity_id' => $activity->id,
                'guest_name' => $payload['guest_name'],
                'guest_email' => $payload['guest_email'],
                'guest_phone' => $payload['guest_phone'] ?? null,
                'notes' => $payload['notes'] ?? null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'confirmed',
            ]);
        });
    }
}
