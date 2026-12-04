<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmAssignmentRule;
use App\Models\Crm\CrmAutomationRule;
use App\Models\Crm\CrmSlaPolicy;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CrmAutomationController extends Controller
{
    public function index(): View
    {
        return view('admin.crm.automation.index', [
            'rules' => CrmAutomationRule::query()->orderBy('id')->get(),
            'assignmentRules' => CrmAssignmentRule::query()->orderBy('id')->get(),
            'slaPolicies' => CrmSlaPolicy::query()->orderBy('target_type')->orderBy('priority')->get(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function toggle(CrmAutomationRule $rule): RedirectResponse
    {
        $rule->update(['is_active' => ! $rule->is_active]);

        return back()->with('status', 'Automation rule updated.');
    }

    public function storeAssignmentRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'target_type' => ['required', 'in:lead,ticket'],
            'strategy' => ['required', 'in:round_robin,least_loaded'],
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        CrmAssignmentRule::query()->create([
            ...$validated,
            'is_active' => true,
        ]);

        return back()->with('status', 'Assignment rule created.');
    }

    public function toggleAssignmentRule(CrmAssignmentRule $assignmentRule): RedirectResponse
    {
        $assignmentRule->update(['is_active' => ! $assignmentRule->is_active]);

        return back()->with('status', 'Assignment rule updated.');
    }

    public function storeSlaPolicy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'target_type' => ['required', 'in:lead,deal,ticket'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'first_response_minutes' => ['required', 'integer', 'min:5'],
            'resolution_minutes' => ['required', 'integer', 'min:15'],
        ]);

        CrmSlaPolicy::query()->create([
            ...$validated,
            'is_active' => true,
        ]);

        return back()->with('status', 'SLA policy created.');
    }
}
