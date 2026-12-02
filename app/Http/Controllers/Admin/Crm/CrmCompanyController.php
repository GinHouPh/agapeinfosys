<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CrmCompanyController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $type = trim((string) $request->query('type', ''));
        $status = trim((string) $request->query('status', ''));

        $companies = CrmCompany::query()
            ->with('accountManager')
            ->withCount(['contacts', 'deals', 'projects', 'invoices'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('company_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('industry', 'like', "%{$search}%");
                });
            })
            ->when($type !== '', fn ($q) => $q->where('company_type', $type))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => CrmCompany::query()->count(),
            'clients' => CrmCompany::query()->where('company_type', 'client')->count(),
            'prospects' => CrmCompany::query()->where('company_type', 'prospect')->count(),
            'active' => CrmCompany::query()->where('status', 'active')->count(),
        ];

        return view('admin.crm.companies.index', compact('companies', 'summary', 'search', 'type', 'status'));
    }

    public function create(): View
    {
        return view('admin.crm.companies.form', [
            'company' => new CrmCompany(['company_type' => 'prospect', 'status' => 'active']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $company = CrmCompany::query()->create($this->validated($request));

        return redirect()
            ->route('admin.crm.companies.show', $company)
            ->with('status', 'Company created.');
    }

    public function show(CrmCompany $company): View
    {
        $company->load([
            'accountManager',
            'contacts',
            'deals',
            'quotations',
            'proposals',
            'contracts',
            'projects',
            'invoices',
            'tickets',
            'documents',
            'activities.assignee',
        ]);

        return view('admin.crm.companies.show', compact('company'));
    }

    public function edit(CrmCompany $company): View
    {
        return view('admin.crm.companies.form', [
            'company' => $company,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, CrmCompany $company): RedirectResponse
    {
        $company->update($this->validated($request));

        return redirect()
            ->route('admin.crm.companies.show', $company)
            ->with('status', 'Company updated.');
    }

    public function destroy(CrmCompany $company): RedirectResponse
    {
        $company->delete();

        return redirect()
            ->route('admin.crm.companies.index')
            ->with('status', 'Company archived.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'industry' => ['nullable', 'string', 'max:100'],
            'company_type' => ['required', 'in:prospect,client,partner,vendor'],
            'status' => ['required', 'in:active,inactive'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'string', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:32'],
            'pan' => ['nullable', 'string', 'max:32'],
            'billing_address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'annual_revenue' => ['nullable', 'numeric', 'min:0'],
            'employee_count' => ['nullable', 'integer', 'min:1'],
            'account_manager_id' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
