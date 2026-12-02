<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CrmContactController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $companyId = (int) $request->query('company_id', 0);
        $status = trim((string) $request->query('status', ''));

        $contacts = CrmContact::query()
            ->with(['company', 'assignee'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('contact_code', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($companyId > 0, fn ($q) => $q->where('company_id', $companyId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.crm.contacts.index', [
            'contacts' => $contacts,
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'search' => $search,
            'companyId' => $companyId,
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.crm.contacts.form', [
            'contact' => new CrmContact([
                'company_id' => $request->query('company_id'),
                'contact_type' => 'client',
                'status' => 'active',
            ]),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $contact = CrmContact::query()->create($this->validated($request));

        return redirect()
            ->route('admin.crm.contacts.show', $contact)
            ->with('status', 'Contact created.');
    }

    public function show(CrmContact $contact): View
    {
        $contact->load(['company', 'user', 'assignee', 'deals', 'activities.assignee', 'communications.sender']);

        return view('admin.crm.contacts.show', compact('contact'));
    }

    public function edit(CrmContact $contact): View
    {
        return view('admin.crm.contacts.form', [
            'contact' => $contact,
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, CrmContact $contact): RedirectResponse
    {
        $contact->update($this->validated($request));

        return redirect()
            ->route('admin.crm.contacts.show', $contact)
            ->with('status', 'Contact updated.');
    }

    public function destroy(CrmContact $contact): RedirectResponse
    {
        $contact->delete();

        return redirect()
            ->route('admin.crm.contacts.index')
            ->with('status', 'Contact archived.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'company_id' => ['nullable', 'exists:crm_companies,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'alternate_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'designation' => ['nullable', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:120'],
            'linkedin_url' => ['nullable', 'string', 'max:255'],
            'contact_type' => ['required', 'in:client,prospect,decision_maker,partner'],
            'is_decision_maker' => ['nullable', 'boolean'],
            'status' => ['required', 'in:active,inactive'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['is_decision_maker'] = $request->boolean('is_decision_maker');

        return $data;
    }
}
