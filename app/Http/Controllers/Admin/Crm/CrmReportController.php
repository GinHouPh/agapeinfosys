<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Enums\Crm\CrmDealStatus;
use App\Enums\Crm\CrmInvoiceStatus;
use App\Enums\Crm\CrmLeadStatus;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmInvoice;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmProject;
use App\Models\Crm\CrmTicket;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CrmReportController extends Controller
{
    public function index(Request $request): View
    {
        $from = (string) $request->query('from', now()->startOfMonth()->toDateString());
        $to = (string) $request->query('to', now()->toDateString());

        $leadsCount = CrmLead::query()->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])->count();
        $convertedCount = CrmLead::query()
            ->where('status', CrmLeadStatus::Converted->value)
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->count();

        $dealsWon = CrmDeal::query()
            ->where('status', CrmDealStatus::Won->value)
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59']);

        $dealsLost = CrmDeal::query()
            ->where('status', CrmDealStatus::Lost->value)
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59']);

        $invoicedTotal = (float) CrmInvoice::query()
            ->whereNot('status', CrmInvoiceStatus::Cancelled->value)
            ->whereBetween('invoice_date', [$from, $to])
            ->sum('total');

        $collectedTotal = (float) CrmInvoice::query()
            ->whereNot('status', CrmInvoiceStatus::Cancelled->value)
            ->whereBetween('invoice_date', [$from, $to])
            ->sum('paid_amount');

        $metrics = [
            'leads_created' => $leadsCount,
            'leads_converted' => $convertedCount,
            'lead_conversion_rate' => $leadsCount > 0 ? round(($convertedCount / $leadsCount) * 100, 1) : 0,
            'deals_won_count' => $dealsWon->count(),
            'deals_won_value' => (float) $dealsWon->sum('value'),
            'deals_lost_count' => $dealsLost->count(),
            'invoiced_total' => $invoicedTotal,
            'collected_total' => $collectedTotal,
            'outstanding_total' => max(0, $invoicedTotal - $collectedTotal),
            'projects_total' => CrmProject::query()->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])->count(),
            'tickets_total' => CrmTicket::query()->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])->count(),
        ];

        $salesByOwner = CrmDeal::query()
            ->with('owner')
            ->where('status', CrmDealStatus::Won->value)
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->get()
            ->groupBy('owner_id')
            ->map(function ($deals): array {
                return [
                    'owner' => $deals->first()->owner?->name ?? 'Unassigned',
                    'won_count' => $deals->count(),
                    'won_value' => (float) $deals->sum('value'),
                ];
            })
            ->values();

        return view('admin.crm.reports.index', compact('from', 'to', 'metrics', 'salesByOwner'));
    }

    public function export(Request $request): StreamedResponse
    {
        $rawType = (string) $request->query('type', 'deals');
        $type = in_array($rawType, ['deals', 'invoices'], true) ? $rawType : 'deals';

        return response()->streamDownload(function () use ($type): void {
            $handle = fopen('php://output', 'w');

            if ($type === 'invoices') {
                fputcsv($handle, ['Invoice #', 'Company', 'Date', 'Due Date', 'Total', 'Paid', 'Status']);
                foreach (CrmInvoice::query()->with('company')->latest('id')->cursor() as $invoice) {
                    fputcsv($handle, [
                        $invoice->invoice_number,
                        $invoice->company?->name,
                        $invoice->invoice_date?->toDateString(),
                        $invoice->due_date?->toDateString(),
                        $invoice->total,
                        $invoice->paid_amount,
                        $invoice->status->label(),
                    ]);
                }
            } else {
                fputcsv($handle, ['Deal Code', 'Title', 'Company', 'Stage', 'Status', 'Value', 'Probability', 'Owner']);
                foreach (CrmDeal::query()->with(['company', 'owner'])->latest('id')->cursor() as $deal) {
                    fputcsv($handle, [
                        $deal->deal_code,
                        $deal->title,
                        $deal->company?->name,
                        $deal->stage->label(),
                        $deal->status->label(),
                        $deal->value,
                        $deal->probability,
                        $deal->owner?->name,
                    ]);
                }
            }

            fclose($handle);
        }, "crm-{$type}-report.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
