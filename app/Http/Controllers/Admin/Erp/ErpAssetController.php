<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Enums\Erp\ErpAssetStatus;
use App\Http\Controllers\Controller;
use App\Models\Erp\ErpAccount;
use App\Models\Erp\ErpAsset;
use App\Models\Erp\ErpCompany;
use App\Services\Erp\ErpDocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class ErpAssetController extends Controller
{
    public function __construct(
        public ErpDocumentService $documents,
    ) {}

    public function index(): View
    {
        $assets = ErpAsset::query()->with('company')->latest('id')->paginate(20);
        $companies = ErpCompany::query()->orderBy('name')->get();
        $accounts = ErpAccount::query()->where('is_group', false)->orderBy('name')->get();

        return view('admin.erp.assets.index', compact('assets', 'companies', 'accounts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:80'],
            'purchase_date' => ['required', 'date'],
            'gross_purchase_amount' => ['required', 'numeric', 'min:0.01'],
            'depreciation_method' => ['required', 'in:straight_line,double_declining'],
            'useful_life_months' => ['required', 'integer', 'min:1', 'max:600'],
            'depreciation_expense_account_id' => ['nullable', 'exists:erp_accounts,id'],
            'accumulated_depreciation_account_id' => ['nullable', 'exists:erp_accounts,id'],
        ]);

        $data['current_value'] = $data['gross_purchase_amount'];
        $data['status'] = ErpAssetStatus::Submitted;
        $data['created_by'] = $request->user()?->id;

        $asset = ErpAsset::query()->create($data);

        return back()->with('status', "Asset {$asset->asset_code} registered.");
    }

    public function depreciate(Request $request, ErpAsset $asset): RedirectResponse
    {
        $postingDate = $request->input('posting_date', now()->toDateString());

        try {
            $this->documents->postAssetDepreciation($asset, $postingDate, $request->user()?->id);

            return back()->with('status', "Depreciation posted for {$asset->asset_code}.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
