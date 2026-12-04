<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Enums\Crm\CrmDealStage;
use App\Enums\Crm\CrmDealStatus;
use App\Enums\Crm\CrmLeadStatus;
use App\Enums\Crm\CrmPriority;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCampaign;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmLead;
use App\Models\User;
use App\Services\Crm\CrmAutomationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CrmLeadController extends Controller
{
    public function __construct(private readonly CrmAutomationService $automation) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = CrmLeadStatus::tryFrom((string) $request->query('status', ''));
        $priority = CrmPriority::tryFrom((string) $request->query('priority', ''));
        $source = trim((string) $request->query('source', ''));
        $view = (string) $request->query('view', 'all');

        $leads = CrmLead::query()
            ->with(['assignee', 'campaign'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('lead_code', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->when($priority !== null, fn ($q) => $q->where('priority', $priority->value))
            ->when($source !== '', fn ($q) => $q->where('source', $source))
            ->when($view === 'my', fn ($q) => $q->where('assigned_to', auth()->id()))
            ->when($view === 'unassigned', fn ($q) => $q->whereNull('assigned_to'))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => CrmLead::query()->count(),
            'new' => CrmLead::query()->where('status', CrmLeadStatus::New)->count(),
            'qualified' => CrmLead::query()->where('status', CrmLeadStatus::Qualified)->count(),
            'converted' => CrmLead::query()->where('status', CrmLeadStatus::Converted)->count(),
        ];

        return view('admin.crm.leads.index', [
            'leads' => $leads,
            'summary' => $summary,
            'statuses' => CrmLeadStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'search' => $search,
            'status' => $status,
            'priority' => $priority,
            'source' => $source,
            'view' => $view,
        ]);
    }

    public function create(): View
    {
        return view('admin.crm.leads.form', [
            'lead' => new CrmLead(['status' => CrmLeadStatus::New, 'priority' => CrmPriority::Medium, 'source' => 'manual']),
            'statuses' => CrmLeadStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'campaigns' => CrmCampaign::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $lead = CrmLead::query()->create($validated);

        $this->automation->handleLeadCreated($lead);

        return redirect()
            ->route('admin.crm.leads.show', $lead)
            ->with('status', 'Lead created.');
    }

    public function show(CrmLead $lead): View
    {
        $lead->load([
            'assignee',
            'campaign',
            'convertedCompany',
            'convertedContact',
            'convertedDeal',
            'activities.assignee',
            'communications.sender',
            'crmNotes.creator',
            'statusLogs.changer',
        ]);

        return view('admin.crm.leads.show', [
            'lead' => $lead,
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => CrmLeadStatus::cases(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(CrmLead $lead): View
    {
        return view('admin.crm.leads.form', [
            'lead' => $lead,
            'statuses' => CrmLeadStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'campaigns' => CrmCampaign::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, CrmLead $lead): RedirectResponse
    {
        $lead->update($this->validated($request));

        return redirect()
            ->route('admin.crm.leads.show', $lead)
            ->with('status', 'Lead updated.');
    }

    public function destroy(CrmLead $lead): RedirectResponse
    {
        $lead->delete();

        return redirect()
            ->route('admin.crm.leads.index')
            ->with('status', 'Lead archived.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:crm_leads,id'],
            'action' => ['required', 'in:assign,status,delete'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'status' => ['nullable', Rule::enum(CrmLeadStatus::class)],
        ]);

        $query = CrmLead::query()->whereIn('id', $validated['ids']);

        if ($validated['action'] === 'assign') {
            $query->update(['assigned_to' => $validated['assigned_to'] ?? null]);
        } elseif ($validated['action'] === 'status' && ! empty($validated['status'])) {
            foreach ($query->get() as $lead) {
                $lead->update(['status' => $validated['status']]);
            }
        } elseif ($validated['action'] === 'delete') {
            $query->delete();
        }

        return back()->with('status', 'Bulk action applied to '.count($validated['ids']).' leads.');
    }

    public function convert(Request $request, CrmLead $lead): RedirectResponse
    {
        if ($lead->status === CrmLeadStatus::Converted) {
            return redirect()
                ->route('admin.crm.leads.show', $lead)
                ->with('error', 'This lead has already been converted.');
        }

        $validated = $request->validate([
            'company_id' => ['nullable', 'exists:crm_companies,id'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'create_deal' => ['nullable', 'boolean'],
            'deal_title' => ['nullable', 'string', 'max:255'],
            'deal_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($lead, $validated): void {
            $company = null;
            if (! empty($validated['company_id'])) {
                $company = CrmCompany::query()->find($validated['company_id']);
            } elseif (! empty($validated['company_name']) || ! empty($lead->company_name)) {
                $company = CrmCompany::query()->create([
                    'name' => $validated['company_name'] ?: $lead->company_name,
                    'industry' => $lead->industry,
                    'email' => $lead->email,
                    'phone' => $lead->phone,
                    'website' => $lead->website,
                    'city' => $lead->city,
                    'country' => $lead->country,
                    'company_type' => 'prospect',
                    'status' => 'active',
                    'account_manager_id' => $lead->assigned_to ?? auth()->id(),
                ]);
            }

            $contact = null;
            if ($lead->email) {
                $contact = CrmContact::query()->where('email', $lead->email)->first();
            }

            if ($contact && $contact->company_id === null && $company !== null) {
                $contact->update(['company_id' => $company->id]);
            }

            if (! $contact) {
                $contact = CrmContact::query()->create([
                    'company_id' => $company?->id,
                    'first_name' => $lead->first_name,
                    'last_name' => $lead->last_name,
                    'email' => $lead->email,
                    'phone' => $lead->phone,
                    'whatsapp' => $lead->whatsapp,
                    'designation' => $lead->designation,
                    'contact_type' => 'prospect',
                    'is_decision_maker' => true,
                    'status' => 'active',
                    'assigned_to' => $lead->assigned_to ?? auth()->id(),
                    'notes' => $lead->notes,
                ]);
            }

            $deal = null;
            if (! empty($validated['create_deal'])) {
                $deal = CrmDeal::query()->create([
                    'title' => $validated['deal_title'] ?: ($lead->company_name ? "{$lead->company_name} — {$lead->interested_service}" : $lead->full_name),
                    'company_id' => $company?->id,
                    'contact_id' => $contact->id,
                    'lead_id' => $lead->id,
                    'campaign_id' => $lead->campaign_id,
                    'stage' => CrmDealStage::Qualified,
                    'status' => CrmDealStatus::Open,
                    'value' => $validated['deal_value'] ?? $lead->estimated_budget ?? 0,
                    'probability' => CrmDealStage::Qualified->defaultProbability(),
                    'priority' => $lead->priority ?? CrmPriority::Medium,
                    'owner_id' => $lead->assigned_to ?? auth()->id(),
                    'description' => $lead->requirements,
                ]);
            }

            $lead->update([
                'status' => CrmLeadStatus::Converted,
                'converted_company_id' => $company?->id,
                'converted_contact_id' => $contact->id,
                'converted_deal_id' => $deal?->id,
                'converted_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.crm.leads.show', $lead)
            ->with('status', 'Lead converted successfully.');
    }

    public function export(): StreamedResponse
    {
        $leads = CrmLead::query()->with('assignee')->latest('id')->get();

        return response()->streamDownload(function () use ($leads): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Code', 'Name', 'Company', 'Email', 'Phone', 'Service', 'Source', 'Status', 'Priority', 'Score', 'Assigned To', 'Created']);

            foreach ($leads as $lead) {
                fputcsv($handle, [
                    $lead->lead_code,
                    $lead->full_name,
                    $lead->company_name,
                    $lead->email,
                    $lead->phone,
                    $lead->interested_service,
                    $lead->source,
                    $lead->status->label(),
                    $lead->priority->label(),
                    $lead->score,
                    $lead->assignee?->name,
                    $lead->created_at?->toDateTimeString(),
                ]);
            }

            fclose($handle);
        }, 'crm-leads.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'string', 'max:255'],
            'industry' => ['nullable', 'string', 'max:100'],
            'designation' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'source' => ['required', 'string', 'max:60'],
            'source_details' => ['nullable', 'string', 'max:255'],
            'campaign_id' => ['nullable', 'exists:crm_campaigns,id'],
            'interested_service' => ['nullable', 'string', 'max:255'],
            'estimated_budget' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::enum(CrmLeadStatus::class)],
            'priority' => ['required', Rule::enum(CrmPriority::class)],
            'score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'requirements' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
