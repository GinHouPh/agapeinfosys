<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Enums\Crm\CrmActivityStatus;
use App\Enums\Crm\CrmDealStage;
use App\Enums\Crm\CrmDealStatus;
use App\Enums\Crm\CrmInvoiceStatus;
use App\Enums\Crm\CrmLeadStatus;
use App\Enums\Crm\CrmProjectStatus;
use App\Enums\Crm\CrmTicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmActivity;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmInvoice;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmProject;
use App\Models\Crm\CrmQuotation;
use App\Models\Crm\CrmTicket;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CrmDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $period = (string) $request->query('period', '30d');
        $since = match ($period) {
            '7d' => now()->subDays(7),
            '90d' => now()->subDays(90),
            'year' => now()->startOfYear(),
            default => now()->subDays(30),
        };

        $totalLeads = CrmLead::query()->count();
        $convertedLeads = CrmLead::query()->where('status', CrmLeadStatus::Converted->value)->count();
        $openDeals = CrmDeal::query()->where('status', CrmDealStatus::Open->value)->get(['value', 'probability']);
        $wonDealsValue = (float) CrmDeal::query()->where('status', CrmDealStatus::Won->value)->sum('value');
        $totalInvoiced = (float) CrmInvoice::query()->whereNot('status', CrmInvoiceStatus::Cancelled->value)->sum('total');
        $totalCollected = (float) CrmInvoice::query()->whereNot('status', CrmInvoiceStatus::Cancelled->value)->sum('paid_amount');

        $kpis = [
            'total_leads' => $totalLeads,
            'new_leads' => CrmLead::query()->where('created_at', '>=', $since)->count(),
            'qualified_leads' => CrmLead::query()->where('status', CrmLeadStatus::Qualified->value)->count(),
            'conversion_rate' => $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 1) : 0,
            'active_deals' => $openDeals->count(),
            'pipeline_value' => (float) $openDeals->sum('value'),
            'weighted_pipeline' => round($openDeals->sum(fn (CrmDeal $d): float => (float) $d->value * ($d->probability / 100)), 2),
            'won_revenue' => $wonDealsValue,
            'total_contacts' => CrmContact::query()->count(),
            'total_companies' => CrmCompany::query()->count(),
            'active_projects' => CrmProject::query()->where('status', CrmProjectStatus::Active->value)->count(),
            'open_tickets' => CrmTicket::query()->whereNotIn('status', [CrmTicketStatus::Resolved->value, CrmTicketStatus::Closed->value])->count(),
            'pending_quotations' => CrmQuotation::query()->whereIn('status', ['draft', 'sent', 'viewed'])->count(),
            'outstanding_invoices' => max(0, $totalInvoiced - $totalCollected),
        ];

        $funnelStats = CrmDeal::query()
            ->selectRaw('stage, count(*) as deals_count, coalesce(sum(value), 0) as deals_value')
            ->groupBy('stage')
            ->get()
            ->keyBy(fn ($row): string => $row->stage instanceof CrmDealStage ? $row->stage->value : (string) $row->stage);

        $funnel = collect(CrmDealStage::cases())->map(function (CrmDealStage $stage) use ($funnelStats): array {
            $row = $funnelStats->get($stage->value);

            return [
                'label' => $stage->label(),
                'count' => (int) ($row?->deals_count ?? 0),
                'value' => (float) ($row?->deals_value ?? 0),
            ];
        });

        $leadSources = CrmLead::query()
            ->selectRaw('source, count(*) as total')
            ->groupBy('source')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $upcomingActivities = CrmActivity::query()
            ->with(['assignee', 'subjectRecord'])
            ->whereNotIn('status', [CrmActivityStatus::Completed->value, CrmActivityStatus::Cancelled->value])
            ->orderBy('due_at')
            ->limit(8)
            ->get();

        $recentLeads = CrmLead::query()->with('assignee')->latest('id')->limit(6)->get();
        $recentDeals = CrmDeal::query()->with(['company', 'owner'])->latest('id')->limit(6)->get();

        return view('admin.crm.dashboard', compact(
            'period',
            'kpis',
            'funnel',
            'leadSources',
            'upcomingActivities',
            'recentLeads',
            'recentDeals',
        ));
    }
}
