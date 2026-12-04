<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Enums\Crm\CrmPriority;
use App\Enums\Crm\CrmProjectStatus;
use App\Enums\Crm\CrmProposalStatus;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmProject;
use App\Models\Crm\CrmProposal;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CrmProposalController extends Controller
{
    public function index(Request $request): View
    {
        $status = CrmProposalStatus::tryFrom((string) $request->query('status', ''));

        $proposals = CrmProposal::query()
            ->with(['company', 'contact', 'deal', 'owner'])
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.crm.proposals.index', [
            'proposals' => $proposals,
            'statuses' => CrmProposalStatus::cases(),
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.crm.proposals.form', [
            'proposal' => new CrmProposal([
                'company_id' => $request->query('company_id'),
                'contact_id' => $request->query('contact_id'),
                'deal_id' => $request->query('deal_id'),
                'submitted_date' => now()->toDateString(),
                'expiry_date' => now()->addDays(30)->toDateString(),
                'currency' => 'INR',
                'status' => CrmProposalStatus::Draft,
            ]),
            'statuses' => CrmProposalStatus::cases(),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'deals' => CrmDeal::query()->orderByDesc('id')->get(['id', 'title', 'deal_code']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $proposal = CrmProposal::query()->create($this->validated($request));

        return redirect()
            ->route('admin.crm.proposals.show', $proposal)
            ->with('status', 'Proposal created.');
    }

    public function show(CrmProposal $proposal): View
    {
        $proposal->load(['company', 'contact', 'deal', 'owner']);

        return view('admin.crm.proposals.show', compact('proposal'));
    }

    public function edit(CrmProposal $proposal): View
    {
        return view('admin.crm.proposals.form', [
            'proposal' => $proposal,
            'statuses' => CrmProposalStatus::cases(),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'deals' => CrmDeal::query()->orderByDesc('id')->get(['id', 'title', 'deal_code']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, CrmProposal $proposal): RedirectResponse
    {
        $proposal->update($this->validated($request));

        return redirect()
            ->route('admin.crm.proposals.show', $proposal)
            ->with('status', 'Proposal updated.');
    }

    public function convertToProject(CrmProposal $proposal): RedirectResponse
    {
        if (in_array($proposal->status, [CrmProposalStatus::Accepted, CrmProposalStatus::Rejected], true)) {
            return back()->withErrors(['proposal' => 'Only pending or sent proposals can be converted to a project.']);
        }

        $project = DB::transaction(function () use ($proposal): CrmProject {
            $project = CrmProject::query()->create([
                'name' => $proposal->title,
                'company_id' => $proposal->company_id,
                'contact_id' => $proposal->contact_id,
                'deal_id' => $proposal->deal_id,
                'manager_id' => $proposal->owner_id ?? auth()->id(),
                'status' => CrmProjectStatus::Upcoming,
                'priority' => CrmPriority::Medium,
                'budget' => $proposal->estimated_value,
                'currency' => $proposal->currency,
                'start_date' => now()->toDateString(),
                'description' => $proposal->scope_of_work ?: $proposal->executive_summary,
            ]);

            $proposal->update(['status' => CrmProposalStatus::Accepted]);

            return $project;
        });

        return redirect()
            ->route('admin.crm.projects.show', $project)
            ->with('status', "Created project {$project->project_code} from proposal.");
    }

    public function destroy(CrmProposal $proposal): RedirectResponse
    {
        $proposal->delete();

        return redirect()
            ->route('admin.crm.proposals.index')
            ->with('status', 'Proposal deleted.');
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
            'estimated_value' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:10'],
            'submitted_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'status' => ['required', Rule::enum(CrmProposalStatus::class)],
            'executive_summary' => ['nullable', 'string'],
            'scope_of_work' => ['nullable', 'string'],
            'deliverables' => ['nullable', 'string'],
            'timeline' => ['nullable', 'string'],
            'pricing_summary' => ['nullable', 'string'],
            'terms_conditions' => ['nullable', 'string'],
            'owner_id' => ['nullable', 'exists:users,id'],
        ]);
    }
}
