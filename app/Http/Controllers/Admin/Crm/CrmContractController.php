<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Enums\Crm\CrmContractStatus;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmContract;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmProposal;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CrmContractController extends Controller
{
    public function index(Request $request): View
    {
        $status = CrmContractStatus::tryFrom((string) $request->query('status', ''));

        $contracts = CrmContract::query()
            ->with(['company', 'contact', 'owner'])
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.crm.contracts.index', [
            'contracts' => $contracts,
            'statuses' => CrmContractStatus::cases(),
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.crm.contracts.form', [
            'contract' => new CrmContract([
                'company_id' => $request->query('company_id'),
                'contact_id' => $request->query('contact_id'),
                'deal_id' => $request->query('deal_id'),
                'contract_type' => 'service_agreement',
                'currency' => 'INR',
                'status' => CrmContractStatus::Draft,
            ]),
            'statuses' => CrmContractStatus::cases(),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'deals' => CrmDeal::query()->orderByDesc('id')->get(['id', 'title', 'deal_code']),
            'proposals' => CrmProposal::query()->orderByDesc('id')->get(['id', 'title', 'proposal_number']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if ($request->hasFile('document')) {
            $data['document_path'] = $request->file('document')->store('crm/contracts', 'public');
        }

        $contract = CrmContract::query()->create($data);

        return redirect()
            ->route('admin.crm.contracts.show', $contract)
            ->with('status', 'Contract created.');
    }

    public function show(CrmContract $contract): View
    {
        $contract->load(['company', 'contact', 'deal', 'proposal', 'owner']);

        return view('admin.crm.contracts.show', compact('contract'));
    }

    public function edit(CrmContract $contract): View
    {
        return view('admin.crm.contracts.form', [
            'contract' => $contract,
            'statuses' => CrmContractStatus::cases(),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'deals' => CrmDeal::query()->orderByDesc('id')->get(['id', 'title', 'deal_code']),
            'proposals' => CrmProposal::query()->orderByDesc('id')->get(['id', 'title', 'proposal_number']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, CrmContract $contract): RedirectResponse
    {
        $data = $this->validated($request);

        if ($request->hasFile('document')) {
            if ($contract->document_path) {
                Storage::disk('local')->delete($contract->document_path);
                Storage::disk('public')->delete($contract->document_path);
            }

            $data['document_path'] = $request->file('document')->store('crm/contracts', 'local');
        }

        $contract->update($data);

        return redirect()
            ->route('admin.crm.contracts.show', $contract)
            ->with('status', 'Contract updated.');
    }

    public function destroy(CrmContract $contract): RedirectResponse
    {
        if ($contract->document_path) {
            Storage::disk('local')->delete($contract->document_path);
            Storage::disk('public')->delete($contract->document_path);
        }

        $contract->delete();

        return redirect()
            ->route('admin.crm.contracts.index')
            ->with('status', 'Contract deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'company_id' => ['nullable', 'exists:crm_companies,id'],
            'contact_id' => ['nullable', 'exists:crm_contacts,id'],
            'deal_id' => ['nullable', 'exists:crm_deals,id'],
            'proposal_id' => ['nullable', 'exists:crm_proposals,id'],
            'contract_type' => ['required', 'string', 'max:60'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'renewal_date' => ['nullable', 'date'],
            'value' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:10'],
            'status' => ['required', Rule::enum(CrmContractStatus::class)],
            'terms' => ['nullable', 'string'],
            'owner_id' => ['nullable', 'exists:users,id'],
            'document' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,png,jpg,jpeg,webp'],
        ]);
    }
}
