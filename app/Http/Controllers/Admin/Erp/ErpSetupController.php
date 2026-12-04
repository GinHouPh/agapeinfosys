<?php

namespace App\Http\Controllers\Admin\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\ErpAccount;
use App\Models\Erp\ErpCompany;
use App\Models\Erp\ErpCostCenter;
use App\Models\Erp\ErpFiscalYear;
use App\Models\Erp\ErpTaxTemplate;
use App\Models\Erp\ErpUom;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ErpSetupController extends Controller
{
    public function index(): View
    {
        $companies = ErpCompany::query()->orderByDesc('is_default')->orderBy('name')->get();
        $fiscalYears = ErpFiscalYear::query()->with('company')->latest('start_date')->get();
        $costCenters = ErpCostCenter::query()->with('company')->orderBy('code')->get();
        $uoms = ErpUom::query()->orderBy('name')->get();
        $taxTemplates = ErpTaxTemplate::query()->with(['company', 'account'])->orderBy('name')->get();
        $accounts = ErpAccount::query()->where('is_group', false)->orderBy('name')->get();

        return view('admin.erp.setup.index', compact(
            'companies',
            'fiscalYears',
            'costCenters',
            'uoms',
            'taxTemplates',
            'accounts',
        ));
    }

    public function storeCompany(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:erp_companies,name'],
            'abbr' => ['required', 'string', 'max:16', 'unique:erp_companies,abbr'],
            'default_currency' => ['required', 'string', 'max:10'],
            'country' => ['required', 'string', 'max:80'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string'],
        ]);

        if (! ErpCompany::query()->where('is_default', true)->exists()) {
            $data['is_default'] = true;
        }

        ErpCompany::query()->create($data);

        return back()->with('status', 'Company created.');
    }

    public function storeFiscalYear(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'name' => ['required', 'string', 'max:64'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ]);

        ErpFiscalYear::query()->create($data);

        return back()->with('status', 'Fiscal Year created.');
    }

    public function storeCostCenter(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'code' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        ErpCostCenter::query()->create($data);

        return back()->with('status', 'Cost Center created.');
    }

    public function storeUom(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:erp_uoms,name'],
            'abbreviation' => ['required', 'string', 'max:20', 'unique:erp_uoms,abbreviation'],
            'must_be_whole_number' => ['nullable', 'boolean'],
        ]);

        $data['must_be_whole_number'] = (bool) ($data['must_be_whole_number'] ?? false);
        ErpUom::query()->create($data);

        return back()->with('status', 'UOM created.');
    }

    public function storeTaxTemplate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:erp_companies,id'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:sales,purchase'],
            'rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'account_id' => ['required', 'exists:erp_accounts,id'],
        ]);

        ErpTaxTemplate::query()->create($data);

        return back()->with('status', 'Tax Template created.');
    }
}
