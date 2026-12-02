<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Enums\Crm\CrmActivityStatus;
use App\Enums\Crm\CrmActivityType;
use App\Enums\Crm\CrmPriority;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmActivity;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmProject;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CrmActivityController extends Controller
{
    public function index(Request $request): View
    {
        $type = CrmActivityType::tryFrom((string) $request->query('type', ''));
        $status = CrmActivityStatus::tryFrom((string) $request->query('status', ''));
        $mine = $request->boolean('mine');

        $activities = CrmActivity::query()
            ->with(['assignee', 'creator', 'subjectRecord'])
            ->when($type !== null, fn ($q) => $q->where('type', $type->value))
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->when($mine, fn ($q) => $q->where('assigned_to', auth()->id()))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.crm.activities.index', [
            'activities' => $activities,
            'types' => CrmActivityType::cases(),
            'statuses' => CrmActivityStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'type' => $type,
            'status' => $status,
            'mine' => $mine,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(CrmActivityType::class)],
            'status' => ['required', Rule::enum(CrmActivityStatus::class)],
            'priority' => ['required', Rule::enum(CrmPriority::class)],
            'start_at' => ['nullable', 'date'],
            'due_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'subject_kind' => ['nullable', 'in:lead,contact,company,deal,project'],
            'subject_id' => ['nullable', 'integer'],
        ]);

        $subjectType = match ($validated['subject_kind'] ?? null) {
            'lead' => CrmLead::class,
            'contact' => CrmContact::class,
            'company' => CrmCompany::class,
            'deal' => CrmDeal::class,
            'project' => CrmProject::class,
            default => null,
        };

        CrmActivity::query()->create([
            'subject' => $validated['subject'],
            'type' => $validated['type'],
            'status' => $validated['status'],
            'priority' => $validated['priority'],
            'start_at' => $validated['start_at'] ?? null,
            'due_at' => $validated['due_at'] ?? null,
            'completed_at' => $validated['status'] === CrmActivityStatus::Completed->value ? now() : null,
            'description' => $validated['description'] ?? null,
            'assigned_to' => $validated['assigned_to'] ?? auth()->id(),
            'created_by' => auth()->id(),
            'subject_type' => $subjectType,
            'subject_id' => $subjectType ? ($validated['subject_id'] ?? null) : null,
        ]);

        return back()->with('status', 'Activity logged.');
    }

    public function complete(CrmActivity $activity): RedirectResponse
    {
        $activity->update([
            'status' => CrmActivityStatus::Completed,
            'completed_at' => now(),
        ]);

        return back()->with('status', 'Activity marked completed.');
    }

    public function destroy(CrmActivity $activity): RedirectResponse
    {
        $activity->delete();

        return back()->with('status', 'Activity deleted.');
    }
}
