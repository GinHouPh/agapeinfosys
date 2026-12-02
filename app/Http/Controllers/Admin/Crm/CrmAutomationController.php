<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmAutomationRule;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CrmAutomationController extends Controller
{
    public function index(): View
    {
        $rules = CrmAutomationRule::query()->orderBy('id')->get();

        return view('admin.crm.automation.index', compact('rules'));
    }

    public function toggle(CrmAutomationRule $rule): RedirectResponse
    {
        $rule->update(['is_active' => ! $rule->is_active]);

        return back()->with('status', 'Automation rule updated.');
    }
}
