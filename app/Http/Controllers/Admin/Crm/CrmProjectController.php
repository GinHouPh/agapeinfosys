<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Enums\Crm\CrmPriority;
use App\Enums\Crm\CrmProjectStatus;
use App\Enums\Crm\CrmTaskStatus;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmContract;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmMilestone;
use App\Models\Crm\CrmProject;
use App\Models\Crm\CrmProjectTask;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CrmProjectController extends Controller
{
    public function index(Request $request): View
    {
        $status = CrmProjectStatus::tryFrom((string) $request->query('status', ''));

        $projects = CrmProject::query()
            ->with(['company', 'manager'])
            ->withCount('tasks')
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.crm.projects.index', [
            'projects' => $projects,
            'statuses' => CrmProjectStatus::cases(),
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.crm.projects.form', [
            'project' => new CrmProject([
                'company_id' => $request->query('company_id'),
                'contact_id' => $request->query('contact_id'),
                'deal_id' => $request->query('deal_id'),
                'status' => CrmProjectStatus::Upcoming,
                'priority' => CrmPriority::Medium,
                'currency' => 'INR',
                'progress' => 0,
            ]),
            'statuses' => CrmProjectStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'deals' => CrmDeal::query()->orderByDesc('id')->get(['id', 'title', 'deal_code']),
            'contracts' => CrmContract::query()->orderByDesc('id')->get(['id', 'title', 'contract_number']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $project = CrmProject::query()->create($this->validated($request));

        return redirect()
            ->route('admin.crm.projects.show', $project)
            ->with('status', 'Project created.');
    }

    public function show(CrmProject $project): View
    {
        $project->load([
            'company',
            'contact',
            'deal',
            'contract',
            'manager',
            'tasks.assignee',
            'milestones',
            'invoices',
            'tickets',
            'documents',
        ]);

        return view('admin.crm.projects.show', [
            'project' => $project,
            'taskStatuses' => CrmTaskStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(CrmProject $project): View
    {
        return view('admin.crm.projects.form', [
            'project' => $project,
            'statuses' => CrmProjectStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'deals' => CrmDeal::query()->orderByDesc('id')->get(['id', 'title', 'deal_code']),
            'contracts' => CrmContract::query()->orderByDesc('id')->get(['id', 'title', 'contract_number']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, CrmProject $project): RedirectResponse
    {
        $data = $this->validated($request);
        if ($data['status'] === CrmProjectStatus::Completed->value && $project->completed_at === null) {
            $data['completed_at'] = now();
            $data['progress'] = 100;
        }

        $project->update($data);

        return redirect()
            ->route('admin.crm.projects.show', $project)
            ->with('status', 'Project updated.');
    }

    public function storeTask(Request $request, CrmProject $project): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'priority' => ['required', Rule::enum(CrmPriority::class)],
            'due_date' => ['nullable', 'date'],
        ]);

        $project->tasks()->create([
            ...$validated,
            'status' => CrmTaskStatus::Todo,
        ]);

        $this->recalculateProgress($project);

        return back()->with('status', 'Task added.');
    }

    public function updateTaskStatus(Request $request, CrmProject $project, CrmProjectTask $task): RedirectResponse
    {
        abort_unless($task->project_id === $project->id, 404);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(CrmTaskStatus::class)],
        ]);

        $status = CrmTaskStatus::from($validated['status']);
        $task->update([
            'status' => $status,
            'completed_at' => $status === CrmTaskStatus::Done ? now() : null,
        ]);

        $this->recalculateProgress($project);

        return back()->with('status', 'Task status updated.');
    }

    public function storeMilestone(Request $request, CrmProject $project): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:pending,in_progress,completed'],
            'description' => ['nullable', 'string'],
        ]);

        $project->milestones()->create([
            ...$validated,
            'amount' => $validated['amount'] ?? 0,
        ]);

        return back()->with('status', 'Milestone added.');
    }

    public function updateMilestoneStatus(Request $request, CrmProject $project, CrmMilestone $milestone): RedirectResponse
    {
        abort_unless($milestone->project_id === $project->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,in_progress,completed'],
        ]);

        $milestone->update($validated);

        return back()->with('status', 'Milestone updated.');
    }

    public function destroy(CrmProject $project): RedirectResponse
    {
        $project->delete();

        return redirect()
            ->route('admin.crm.projects.index')
            ->with('status', 'Project archived.');
    }

    private function recalculateProgress(CrmProject $project): void
    {
        $total = $project->tasks()->count();
        if ($total === 0) {
            return;
        }

        $done = $project->tasks()->where('status', CrmTaskStatus::Done->value)->count();
        $project->update([
            'progress' => (int) round(($done / $total) * 100),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_id' => ['nullable', 'exists:crm_companies,id'],
            'contact_id' => ['nullable', 'exists:crm_contacts,id'],
            'deal_id' => ['nullable', 'exists:crm_deals,id'],
            'contract_id' => ['nullable', 'exists:crm_contracts,id'],
            'manager_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', Rule::enum(CrmProjectStatus::class)],
            'priority' => ['required', Rule::enum(CrmPriority::class)],
            'start_date' => ['nullable', 'date'],
            'deadline' => ['nullable', 'date'],
            'budget' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:10'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'repository_url' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);
    }
}
