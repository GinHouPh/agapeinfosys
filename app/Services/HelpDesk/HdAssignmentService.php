<?php

namespace App\Services\HelpDesk;

use App\Enums\Crm\CrmTicketStatus;
use App\Enums\HelpDesk\HdAgentAvailability;
use App\Models\Crm\CrmTicket;
use App\Models\HelpDesk\HdAgent;
use App\Models\HelpDesk\HdTeam;
use App\Models\User;
use App\Services\Crm\CrmAssignmentService;
use Illuminate\Support\Carbon;

class HdAssignmentService
{
    public function __construct(private readonly CrmAssignmentService $crmAssignment) {}

    public function assignTicket(CrmTicket $ticket): ?int
    {
        if (! empty($ticket->assigned_to)) {
            return (int) $ticket->assigned_to;
        }

        if ($ticket->team_id !== null) {
            /** @var HdTeam|null $team */
            $team = HdTeam::query()->with('members')->find($ticket->team_id);
            if ($team && $team->is_active) {
                $memberIds = $team->members->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
                if ($memberIds !== []) {
                    $pool = $this->filterByAvailabilityTier($memberIds);
                    $chosen = $team->assignment_strategy === 'least_loaded'
                        ? $this->pickLeastLoaded($pool)
                        : $this->pickRoundRobin($pool, $team->last_assigned_user_id);

                    if ($chosen !== null) {
                        $ticket->update(['assigned_to' => $chosen]);
                        $team->update(['last_assigned_user_id' => $chosen]);

                        return $chosen;
                    }
                }
            }
        }

        return $this->crmAssignment->assignIfApplicable($ticket, 'ticket');
    }

    public function setAgentAvailability(
        User $user,
        HdAgentAvailability $availability,
        ?Carbon $expiresAt = null,
        ?User $actor = null,
    ): HdAgent {
        if ($availability !== HdAgentAvailability::Active && $expiresAt === null) {
            $expiresAt = now()->endOfDay();
        } elseif ($availability === HdAgentAvailability::Active) {
            $expiresAt = null;
        }

        return HdAgent::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'availability' => $availability,
                'availability_changed_at' => now(),
                'availability_expires_at' => $expiresAt,
                'availability_changed_by' => $actor?->id ?? $user->id,
                'is_active' => true,
            ],
        );
    }

    public function resetExpiredAvailability(): int
    {
        return HdAgent::query()
            ->where('availability', '!=', HdAgentAvailability::Active->value)
            ->whereNotNull('availability_expires_at')
            ->where('availability_expires_at', '<=', now())
            ->update([
                'availability' => HdAgentAvailability::Active->value,
                'availability_changed_at' => now(),
                'availability_expires_at' => null,
            ]);
    }

    /**
     * Prefer Active agents; fall back to Away; fall back to Unavailable only if no one else is available.
     *
     * @param  list<int>  $memberIds
     * @return list<int>
     */
    private function filterByAvailabilityTier(array $memberIds): array
    {
        $agents = HdAgent::query()
            ->whereIn('user_id', $memberIds)
            ->get()
            ->keyBy('user_id');

        $active = [];
        $away = [];
        $unavailable = [];

        foreach ($memberIds as $id) {
            /** @var HdAgent|null $agent */
            $agent = $agents->get($id);
            $status = $agent?->availability ?? HdAgentAvailability::Active;

            if ($status === HdAgentAvailability::Active) {
                $active[] = $id;
            } elseif ($status === HdAgentAvailability::Away) {
                $away[] = $id;
            } else {
                $unavailable[] = $id;
            }
        }

        if ($active !== []) {
            return $active;
        }

        if ($away !== []) {
            return $away;
        }

        return $unavailable;
    }

    /**
     * @param  list<int>  $userIds
     */
    private function pickRoundRobin(array $userIds, ?int $lastUserId): ?int
    {
        if ($userIds === []) {
            return null;
        }

        if ($lastUserId === null) {
            return $userIds[0];
        }

        $idx = array_search($lastUserId, $userIds, true);
        if ($idx === false || $idx + 1 >= count($userIds)) {
            return $userIds[0];
        }

        return $userIds[$idx + 1];
    }

    /**
     * @param  list<int>  $userIds
     */
    private function pickLeastLoaded(array $userIds): ?int
    {
        if ($userIds === []) {
            return null;
        }

        $counts = array_fill_keys($userIds, 0);

        $rows = CrmTicket::query()
            ->selectRaw('assigned_to, count(*) as total')
            ->whereIn('assigned_to', $userIds)
            ->whereNotIn('status', [CrmTicketStatus::Resolved->value, CrmTicketStatus::Closed->value])
            ->groupBy('assigned_to')
            ->pluck('total', 'assigned_to');

        foreach ($rows as $userId => $total) {
            $counts[(int) $userId] = (int) $total;
        }

        asort($counts);

        return (int) array_key_first($counts);
    }
}
