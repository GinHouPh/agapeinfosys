<?php

namespace App\Services\Crm;

use App\Enums\Crm\CrmTicketStatus;
use App\Models\Crm\CrmAssignmentRule;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmTicket;
use Illuminate\Database\Eloquent\Model;

class CrmAssignmentService
{
    public function assignIfApplicable(Model $record, string $targetType): ?int
    {
        if (! empty($record->assigned_to)) {
            return null;
        }

        $rule = CrmAssignmentRule::query()
            ->where('target_type', $targetType)
            ->where('is_active', true)
            ->first();

        if (! $rule || empty($rule->user_ids)) {
            return null;
        }

        $userIds = array_values(array_map('intval', $rule->user_ids));
        if ($userIds === []) {
            return null;
        }

        $chosenUserId = $rule->strategy === 'least_loaded'
            ? $this->pickLeastLoaded($userIds, $targetType)
            : $this->pickRoundRobin($userIds, $rule->last_assigned_user_id);

        if ($chosenUserId === null) {
            return null;
        }

        $record->update(['assigned_to' => $chosenUserId]);
        $rule->update(['last_assigned_user_id' => $chosenUserId]);

        return $chosenUserId;
    }

    /**
     * @param  list<int>  $userIds
     */
    private function pickRoundRobin(array $userIds, ?int $lastUserId): int
    {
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
    private function pickLeastLoaded(array $userIds, string $targetType): int
    {
        $counts = [];
        foreach ($userIds as $id) {
            $counts[$id] = 0;
        }

        if ($targetType === 'ticket') {
            $rows = CrmTicket::query()
                ->selectRaw('assigned_to, count(*) as total')
                ->whereIn('assigned_to', $userIds)
                ->whereNotIn('status', [CrmTicketStatus::Resolved->value, CrmTicketStatus::Closed->value])
                ->groupBy('assigned_to')
                ->pluck('total', 'assigned_to');
        } else {
            $rows = CrmLead::query()
                ->selectRaw('assigned_to, count(*) as total')
                ->whereIn('assigned_to', $userIds)
                ->whereNotIn('status', ['converted', 'lost'])
                ->groupBy('assigned_to')
                ->pluck('total', 'assigned_to');
        }

        foreach ($rows as $userId => $total) {
            $counts[(int) $userId] = (int) $total;
        }

        asort($counts);

        return (int) array_key_first($counts);
    }
}
