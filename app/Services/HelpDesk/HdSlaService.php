<?php

namespace App\Services\HelpDesk;

use App\Enums\Crm\CrmTicketStatus;
use App\Enums\HelpDesk\HdAgreementStatus;
use App\Models\Crm\CrmTicket;
use App\Models\HelpDesk\HdHoliday;
use App\Models\HelpDesk\HdSlaPolicy;
use App\Models\HelpDesk\HdSlaSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class HdSlaService
{
    public function resolvePolicyForTicket(CrmTicket $ticket): ?HdSlaPolicy
    {
        $today = now()->toDateString();

        $policies = HdSlaPolicy::query()
            ->with(['priorities', 'schedules', 'holidayList.holidays'])
            ->where('is_active', true)
            ->where(function ($q) use ($today): void {
                $q->whereNull('start_date')->orWhere('start_date', '<=', $today);
            })
            ->where(function ($q) use ($today): void {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
            })
            ->orderBy('rank')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        $priorityValue = $ticket->priority instanceof \BackedEnum
            ? $ticket->priority->value
            : (string) ($ticket->priority ?? 'medium');

        foreach ($policies as $policy) {
            if (! $this->matchesConditions($policy, $ticket)) {
                continue;
            }

            if ($policy->priorities->contains('priority', $priorityValue)) {
                return $policy;
            }
        }

        return $policies->firstWhere('is_default', true) ?? $policies->first();
    }

    public function applyPolicy(CrmTicket $ticket): void
    {
        $policy = $this->resolvePolicyForTicket($ticket);
        if (! $policy) {
            return;
        }

        $priorityValue = $ticket->priority instanceof \BackedEnum
            ? $ticket->priority->value
            : (string) ($ticket->priority ?? 'medium');

        $priorityRow = $policy->priorities->firstWhere('priority', $priorityValue)
            ?? $policy->priorities->firstWhere('priority', $policy->default_priority?->value ?? 'medium')
            ?? $policy->priorities->first();

        if (! $priorityRow) {
            return;
        }

        $baseTime = ($ticket->created_at ?? now())->copy();
        $responseBy = $this->addWorkingMinutes($baseTime, $priorityRow->first_response_minutes, $policy);
        $resolutionBy = $policy->apply_for_resolution
            ? $this->addWorkingMinutes($baseTime, $priorityRow->resolution_minutes, $policy)
            : null;

        $ticket->forceFill([
            'sla_id' => $policy->id,
            'response_by' => $responseBy,
            'resolution_by' => $resolutionBy,
            'sla_due_at' => $resolutionBy ?? $responseBy,
            'agreement_status' => $ticket->first_responded_at === null
                ? HdAgreementStatus::FirstResponseDue
                : ($policy->apply_for_resolution ? HdAgreementStatus::ResolutionDue : HdAgreementStatus::Fulfilled),
        ])->saveQuietly();
    }

    public function addWorkingMinutes(Carbon $start, int $minutes, ?HdSlaPolicy $policy): Carbon
    {
        if ($minutes <= 0) {
            return $start->copy();
        }

        if ($policy === null || $policy->schedules->isEmpty()) {
            return $start->copy()->addMinutes($minutes);
        }

        $holidayDates = $this->holidayDateSet($policy);
        $schedulesByDay = $policy->schedules->keyBy(fn (HdSlaSchedule $s): string => strtolower($s->workday));

        $cursor = $start->copy();
        $remaining = $minutes;
        $safetyDays = 0;

        while ($remaining > 0 && $safetyDays < 365) {
            $safetyDays++;
            $dateStr = $cursor->toDateString();
            $dayName = strtolower($cursor->format('l'));

            /** @var HdSlaSchedule|null $schedule */
            $schedule = $schedulesByDay->get($dayName);

            if ($schedule === null || ! $schedule->is_working_day || isset($holidayDates[$dateStr])) {
                $cursor = $cursor->copy()->addDay()->startOfDay();

                continue;
            }

            $intervals = $this->dayIntervals($dateStr, $schedule);
            foreach ($intervals as [$winStart, $winEnd]) {
                if ($cursor->gte($winEnd)) {
                    continue;
                }

                $effectiveStart = $cursor->gt($winStart) ? $cursor->copy() : $winStart->copy();
                $availableMinutes = (int) $effectiveStart->diffInMinutes($winEnd, false);

                if ($availableMinutes <= 0) {
                    continue;
                }

                if ($remaining <= $availableMinutes) {
                    return $effectiveStart->addMinutes($remaining);
                }

                $remaining -= $availableMinutes;
                $cursor = $winEnd->copy();
            }

            $cursor = $cursor->copy()->addDay()->startOfDay();
        }

        return $cursor;
    }

    public function handleStatusTransition(CrmTicket $ticket, CrmTicketStatus $from, CrmTicketStatus $to): void
    {
        if ($from === $to) {
            return;
        }

        // Entering Paused (WaitingCustomer)
        if ($to === CrmTicketStatus::WaitingCustomer) {
            $ticket->forceFill([
                'on_hold_since' => now(),
                'agreement_status' => HdAgreementStatus::Paused,
            ])->saveQuietly();

            return;
        }

        // Leaving Paused
        if ($from === CrmTicketStatus::WaitingCustomer && $ticket->on_hold_since !== null) {
            $holdSeconds = (int) max(0, $ticket->on_hold_since->diffInSeconds(now()));
            $newTotalHold = (int) $ticket->total_hold_seconds + $holdSeconds;

            $newResolutionBy = $ticket->resolution_by?->copy()->addSeconds($holdSeconds);
            $newSlaDueAt = $ticket->sla_due_at?->copy()->addSeconds($holdSeconds);

            $ticket->forceFill([
                'on_hold_since' => null,
                'total_hold_seconds' => $newTotalHold,
                'resolution_by' => $newResolutionBy,
                'sla_due_at' => $newSlaDueAt,
                'agreement_status' => $this->computeOpenAgreementStatus($ticket, $newResolutionBy),
            ])->saveQuietly();
        }

        // Entering Resolved / Closed
        if (in_array($to, [CrmTicketStatus::Resolved, CrmTicketStatus::Closed], true)) {
            $resolvedAt = $ticket->resolved_at ?? now();
            $createdAt = $ticket->created_at ?? now();
            $resolutionSeconds = (int) max(0, $createdAt->diffInSeconds($resolvedAt) - (int) $ticket->total_hold_seconds);

            $fulfilled = $ticket->resolution_by === null || $resolvedAt->lte($ticket->resolution_by);

            $ticket->forceFill([
                'resolved_at' => $resolvedAt,
                'resolution_time_seconds' => $resolutionSeconds,
                'agreement_status' => $fulfilled ? HdAgreementStatus::Fulfilled : HdAgreementStatus::Failed,
            ])->saveQuietly();

            return;
        }

        // Reopening from Resolved / Closed
        if (in_array($from, [CrmTicketStatus::Resolved, CrmTicketStatus::Closed], true)) {
            $ticket->forceFill([
                'resolved_at' => null,
                'agreement_status' => $this->computeOpenAgreementStatus($ticket, $ticket->resolution_by),
            ])->saveQuietly();
        }
    }

    public function recordFirstAgentReply(CrmTicket $ticket): void
    {
        $now = now();
        $updates = [
            'last_agent_reply_at' => $now,
        ];

        if ($ticket->first_responded_at === null) {
            $createdAt = $ticket->created_at ?? $now;
            $updates['first_responded_at'] = $now;
            $updates['first_response_time_seconds'] = (int) max(0, $createdAt->diffInSeconds($now));

            if ($ticket->response_by !== null && $now->gt($ticket->response_by)) {
                $updates['agreement_status'] = HdAgreementStatus::Failed;
            } elseif ($ticket->resolution_by !== null) {
                $updates['agreement_status'] = HdAgreementStatus::ResolutionDue;
            } else {
                $updates['agreement_status'] = HdAgreementStatus::Fulfilled;
            }
        }

        $ticket->forceFill($updates)->saveQuietly();
    }

    public function isOutsideWorkingHours(?HdSlaPolicy $policy = null): bool
    {
        $policy ??= HdSlaPolicy::query()
            ->with(['schedules', 'holidayList.holidays'])
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('rank')
            ->first();

        if (! $policy || $policy->schedules->isEmpty()) {
            return false;
        }

        $now = now();
        $dateStr = $now->toDateString();
        $holidayDates = $this->holidayDateSet($policy);
        if (isset($holidayDates[$dateStr])) {
            return true;
        }

        $dayName = strtolower($now->format('l'));
        /** @var HdSlaSchedule|null $schedule */
        $schedule = $policy->schedules->first(fn (HdSlaSchedule $s): bool => strtolower($s->workday) === $dayName);
        if (! $schedule || ! $schedule->is_working_day) {
            return true;
        }

        foreach ($this->dayIntervals($dateStr, $schedule) as [$start, $end]) {
            if ($now->between($start, $end)) {
                return false;
            }
        }

        return true;
    }

    public function refreshAgreementStatuses(): int
    {
        $now = now();
        $updated = 0;

        $tickets = CrmTicket::query()
            ->whereNotIn('status', [
                CrmTicketStatus::Resolved->value,
                CrmTicketStatus::Closed->value,
                CrmTicketStatus::WaitingCustomer->value,
            ])
            ->where('agreement_status', '!=', HdAgreementStatus::Failed->value)
            ->get();

        foreach ($tickets as $ticket) {
            if ($ticket->first_responded_at === null && $ticket->response_by !== null && $now->gt($ticket->response_by)) {
                $ticket->forceFill(['agreement_status' => HdAgreementStatus::Failed])->saveQuietly();
                $updated++;

                continue;
            }

            if ($ticket->resolution_by !== null && $now->gt($ticket->resolution_by)) {
                $ticket->forceFill(['agreement_status' => HdAgreementStatus::Failed])->saveQuietly();
                $updated++;
            }
        }

        return $updated;
    }

    private function matchesConditions(HdSlaPolicy $policy, CrmTicket $ticket): bool
    {
        $conditions = $policy->conditions ?? [];
        if ($conditions === []) {
            return true;
        }

        if (! empty($conditions['ticket_type_id']) && (int) $conditions['ticket_type_id'] !== (int) $ticket->ticket_type_id) {
            return false;
        }

        if (! empty($conditions['team_id']) && (int) $conditions['team_id'] !== (int) $ticket->team_id) {
            return false;
        }

        return true;
    }

    private function computeOpenAgreementStatus(CrmTicket $ticket, ?Carbon $resolutionBy): HdAgreementStatus
    {
        $now = now();
        if ($ticket->first_responded_at === null) {
            if ($ticket->response_by !== null && $now->gt($ticket->response_by)) {
                return HdAgreementStatus::Failed;
            }

            return HdAgreementStatus::FirstResponseDue;
        }

        if ($resolutionBy !== null && $now->gt($resolutionBy)) {
            return HdAgreementStatus::Failed;
        }

        return $resolutionBy !== null ? HdAgreementStatus::ResolutionDue : HdAgreementStatus::Fulfilled;
    }

    /**
     * @return array<string, bool>
     */
    private function holidayDateSet(HdSlaPolicy $policy): array
    {
        if (! $policy->holidayList) {
            return [];
        }

        $dates = [];
        /** @var Collection<int, HdHoliday> $holidays */
        $holidays = $policy->holidayList->holidays;
        foreach ($holidays as $holiday) {
            $dates[$holiday->holiday_date->toDateString()] = true;
        }

        return $dates;
    }

    /**
     * @return list<array{0: Carbon, 1: Carbon}>
     */
    private function dayIntervals(string $dateStr, HdSlaSchedule $schedule): array
    {
        $start = Carbon::parse("{$dateStr} {$schedule->start_time}");
        $end = Carbon::parse("{$dateStr} {$schedule->end_time}");

        if ($schedule->break_start && $schedule->break_end) {
            $breakStart = Carbon::parse("{$dateStr} {$schedule->break_start}");
            $breakEnd = Carbon::parse("{$dateStr} {$schedule->break_end}");

            if ($breakStart->gt($start) && $breakEnd->lt($end) && $breakEnd->gt($breakStart)) {
                return [
                    [$start, $breakStart],
                    [$breakEnd, $end],
                ];
            }
        }

        return [[$start, $end]];
    }
}
