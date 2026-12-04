<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Enums\Erp\ErpInvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Erp\ErpAccount;
use App\Models\Erp\ErpAsset;
use App\Models\Erp\ErpCompany;
use App\Models\Erp\ErpGlEntry;
use App\Models\Erp\ErpItem;
use App\Models\Erp\ErpPurchaseInvoice;
use App\Models\Erp\ErpPurchaseOrder;
use App\Models\Erp\ErpSalesInvoice;
use App\Models\Erp\ErpSalesOrder;
use App\Models\Erp\ErpStockBin;
use App\Models\Erp\ErpWorkOrder;
use App\Services\Erp\ErpAccountingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ErpDashboardController extends Controller
{
    public function __construct(
        public ErpAccountingService $accounting,
    ) {}

    public function index(): View
    {
        $company = ErpCompany::query()->where('is_default', true)->first()
            ?? ErpCompany::query()->first();

        $totalReceivables = (float) ErpSalesInvoice::query()
            ->whereIn('status', [ErpInvoiceStatus::Unpaid->value, ErpInvoiceStatus::PartlyPaid->value, ErpInvoiceStatus::Overdue->value])
            ->selectRaw('COALESCE(SUM(grand_total - paid_amount), 0) as due')
            ->value('due');

        $totalPayables = (float) ErpPurchaseInvoice::query()
            ->whereIn('status', [ErpInvoiceStatus::Unpaid->value, ErpInvoiceStatus::PartlyPaid->value, ErpInvoiceStatus::Overdue->value])
            ->selectRaw('COALESCE(SUM(grand_total - paid_amount), 0) as due')
            ->value('due');

        $totalStockValue = (float) ErpStockBin::query()->sum('stock_value');
        $totalAssetValue = (float) ErpAsset::query()->sum('current_value');

        $pl = $company ? $this->accounting->profitAndLoss($company->id) : [
            'total_income' => 0.0,
            'total_expense' => 0.0,
            'net_profit' => 0.0,
        ];

        $recentGl = ErpGlEntry::query()
            ->with('account')
            ->where('is_cancelled', false)
            ->latest('id')
            ->limit(10)
            ->get();

        $counts = [
            'items' => ErpItem::query()->count(),
            'sales_orders' => ErpSalesOrder::query()->count(),
            'purchase_orders' => ErpPurchaseOrder::query()->count(),
            'work_orders' => ErpWorkOrder::query()->count(),
        ];

        return view('admin.erp.dashboard', compact(
            'company',
            'totalReceivables',
            'totalPayables',
            'totalStockValue',
            'totalAssetValue',
            'pl',
            'recentGl',
            'counts',
        ));
    }

    public function reports(Request $request): View
    {
        $company = ErpCompany::query()->where('is_default', true)->first()
            ?? ErpCompany::query()->first();

        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');

        $trialBalance = $company ? $this->accounting->trialBalance($company->id, $fromDate, $toDate) : ['rows' => [], 'total_debit' => 0, 'total_credit' => 0];
        $profitAndLoss = $company ? $this->accounting->profitAndLoss($company->id, $fromDate, $toDate) : ['income' => [], 'expense' => [], 'total_income' => 0, 'total_expense' => 0, 'net_profit' => 0];
        $balanceSheet = $company ? $this->accounting->balanceSheet($company->id, $toDate) : ['assets' => [], 'liabilities' => [], 'equity' => [], 'total_assets' => 0, 'total_liabilities' => 0, 'total_equity' => 0, 'net_profit' => 0];

        $glEntries = ErpGlEntry::query()
            ->with(['account', 'company'])
            ->when($company, fn ($q) => $q->where('company_id', $company->id))
            ->when($request->query('account_id'), fn ($q, $id) => $q->where('account_id', $id))
            ->when($fromDate, fn ($q) => $q->whereDate('posting_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('posting_date', '<=', $toDate))
            ->latest('posting_date')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $accounts = ErpAccount::query()->where('is_group', false)->orderBy('name')->get();

        return view('admin.erp.reports', compact(
            'company',
            'fromDate',
            'toDate',
            'trialBalance',
            'profitAndLoss',
            'balanceSheet',
            'glEntries',
            'accounts',
        ));
    }
}
