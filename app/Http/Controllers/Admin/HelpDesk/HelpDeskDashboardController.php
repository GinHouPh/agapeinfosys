<?php

namespace App\Http\Controllers\Admin\HelpDesk;

use App\Enums\Crm\CrmPriority;
use App\Enums\Crm\CrmTicketStatus;
use App\Enums\HelpDesk\HdAgreementStatus;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmTicket;
use App\Models\HelpDesk\HdTeam;
use App\Models\HelpDesk\HdTicketType;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HelpDeskDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $days = (int) $request->query('days', 30);
        if (! in_array($days, [7, 30, 90], true)) {
            $days = 30;
        }

        $teamId = $request->query('team_id') ? (int) $request->query('team_id') : null;
        $agentId = $request->query('agent_id') ? (int) $request->query('agent_id') : null;

        $baseQuery = CrmTicket::query()
            ->where('created_at', '>=', now()->subDays($days))
            ->when($teamId !== null, fn ($q) => $q->where('team_id', $teamId))
            ->when($agentId !== null, fn ($q) => $q->where('assigned_to', $agentId));

        $totalTickets = (clone $baseQuery)->count();
        $openTickets = (clone $baseQuery)
            ->whereNotIn('status', [CrmTicketStatus::Resolved->value, CrmTicketStatus::Closed->value])
            ->count();

        $slaEvaluated = (clone $baseQuery)
            ->whereIn('agreement_status', [HdAgreementStatus::Fulfilled->value, HdAgreementStatus::Failed->value])
            ->count();
        $slaFulfilled = (clone $baseQuery)
            ->where('agreement_status', HdAgreementStatus::Fulfilled->value)
            ->count();
        $slaFulfilledPct = $slaEvaluated > 0 ? round(($slaFulfilled / $slaEvaluated) * 100, 1) : 100.0;

        $avgFirstResponseSeconds = (clone $baseQuery)->whereNotNull('first_response_time_seconds')->avg('first_response_time_seconds');
        $avgResolutionSeconds = (clone $baseQuery)->whereNotNull('resolution_time_seconds')->avg('resolution_time_seconds');
        $avgRating = (clone $baseQuery)->whereNotNull('feedback_rating')->avg('feedback_rating');
        $ratedCount = (clone $baseQuery)->whereNotNull('feedback_rating')->count();

        $byStatus = (clone $baseQuery)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $byPriority = (clone $baseQuery)
            ->selectRaw('priority, count(*) as total')
            ->groupBy('priority')
            ->pluck('total', 'priority')
            ->all();

        $byTeam = HdTeam::query()
            ->withCount(['tickets' => fn ($q) => $q->where('created_at', '>=', now()->subDays($days))])
            ->orderByDesc('tickets_count')
            ->get();

        $byType = HdTicketType::query()
            ->withCount(['tickets' => fn ($q) => $q->where('created_at', '>=', now()->subDays($days))])
            ->orderByDesc('tickets_count')
            ->get();

        $agentPerformance = User::query()
            ->whereHas('assignedTickets', fn ($q) => $q->where('created_at', '>=', now()->subDays($days)))
            ->withCount([
                'assignedTickets as total_assigned' => fn ($q) => $q->where('created_at', '>=', now()->subDays($days)),
                'assignedTickets as resolved_count' => fn ($q) => $q->where('created_at', '>=', now()->subDays($days))
                    ->whereIn('status', [CrmTicketStatus::Resolved->value, CrmTicketStatus::Closed->value]),
            ])
            ->get();

        $slaViolations = CrmTicket::query()
            ->with(['assignee', 'team', 'company'])
            ->where('agreement_status', HdAgreementStatus::Failed->value)
            ->whereNotIn('status', [CrmTicketStatus::Resolved->value, CrmTicketStatus::Closed->value])
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.helpdesk.dashboard', [
            'days' => $days,
            'teamId' => $teamId,
            'agentId' => $agentId,
            'teams' => HdTeam::query()->orderBy('name')->get(),
            'agents' => User::query()->where('is_admin', true)->orWhereHas('roles')->orderBy('name')->get(['id', 'name']),
            'totalTickets' => $totalTickets,
            'openTickets' => $openTickets,
            'slaFulfilledPct' => $slaFulfilledPct,
            'avgFirstResponseMinutes' => $avgFirstResponseSeconds ? round($avgFirstResponseSeconds / 60, 1) : null,
            'avgResolutionHours' => $avgResolutionSeconds ? round($avgResolutionSeconds / 3600, 1) : null,
            'avgRating' => $avgRating ? round((float) $avgRating, 2) : null,
            'ratedCount' => $ratedCount,
            'statuses' => CrmTicketStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'byStatus' => $byStatus,
            'byPriority' => $byPriority,
            'byTeam' => $byTeam,
            'byType' => $byType,
            'agentPerformance' => $agentPerformance,
            'slaViolations' => $slaViolations,
        ]);
    }
}
