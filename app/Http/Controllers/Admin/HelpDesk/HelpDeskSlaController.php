<?php

namespace App\Http\Controllers\Admin\HelpDesk;

use App\Enums\Crm\CrmPriority;
use App\Http\Controllers\Controller;
use App\Models\HelpDesk\HdHoliday;
use App\Models\HelpDesk\HdHolidayList;
use App\Models\HelpDesk\HdSlaPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HelpDeskSlaController extends Controller
{
    public function index(): View
    {
        return view('admin.helpdesk.sla.index', [
            'policies' => HdSlaPolicy::query()->with(['priorities', 'schedules', 'holidayList'])->orderBy('rank')->get(),
            'holidayLists' => HdHolidayList::query()->with('holidays')->orderBy('name')->get(),
            'priorities' => CrmPriority::cases(),
        ]);
    }

    public function storePolicy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:hd_sla_policies,name'],
            'holiday_list_id' => ['nullable', 'exists:hd_holiday_lists,id'],
            'rank' => ['nullable', 'integer', 'min:1'],
            'is_default' => ['nullable', 'boolean'],
            'urgent_response' => ['required', 'integer', 'min:1'],
            'urgent_resolution' => ['required', 'integer', 'min:1'],
            'high_response' => ['required', 'integer', 'min:1'],
            'high_resolution' => ['required', 'integer', 'min:1'],
            'medium_response' => ['required', 'integer', 'min:1'],
            'medium_resolution' => ['required', 'integer', 'min:1'],
            'low_response' => ['required', 'integer', 'min:1'],
            'low_resolution' => ['required', 'integer', 'min:1'],
            'workday_start' => ['required', 'string'],
            'workday_end' => ['required', 'string'],
        ]);

        if ($request->boolean('is_default')) {
            HdSlaPolicy::query()->update(['is_default' => false]);
        }

        $policy = HdSlaPolicy::query()->create([
            'name' => $validated['name'],
            'holiday_list_id' => $validated['holiday_list_id'] ?? null,
            'rank' => (int) ($validated['rank'] ?? 10),
            'is_default' => $request->boolean('is_default'),
            'is_active' => true,
        ]);

        $policy->priorities()->createMany([
            ['priority' => 'urgent', 'first_response_minutes' => $validated['urgent_response'], 'resolution_minutes' => $validated['urgent_resolution']],
            ['priority' => 'high', 'first_response_minutes' => $validated['high_response'], 'resolution_minutes' => $validated['high_resolution']],
            ['priority' => 'medium', 'first_response_minutes' => $validated['medium_response'], 'resolution_minutes' => $validated['medium_resolution']],
            ['priority' => 'low', 'first_response_minutes' => $validated['low_response'], 'resolution_minutes' => $validated['low_resolution']],
        ]);

        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day) {
            $policy->schedules()->create([
                'workday' => $day,
                'start_time' => $validated['workday_start'],
                'end_time' => $validated['workday_end'],
                'is_working_day' => true,
            ]);
        }
        foreach (['saturday', 'sunday'] as $day) {
            $policy->schedules()->create([
                'workday' => $day,
                'start_time' => $validated['workday_start'],
                'end_time' => $validated['workday_end'],
                'is_working_day' => false,
            ]);
        }

        return back()->with('status', "SLA policy \"{$policy->name}\" created.");
    }

    public function togglePolicy(HdSlaPolicy $policy): RedirectResponse
    {
        $policy->update(['is_active' => ! $policy->is_active]);

        return back()->with('status', 'SLA policy status updated.');
    }

    public function storeHolidayList(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:hd_holiday_lists,name'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
        ]);

        HdHolidayList::query()->create($validated);

        return back()->with('status', 'Holiday list created.');
    }

    public function storeHoliday(Request $request, HdHolidayList $holidayList): RedirectResponse
    {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:200'],
        ]);

        $holidayList->holidays()->create($validated);

        return back()->with('status', 'Holiday added.');
    }

    public function destroyHoliday(HdHoliday $holiday): RedirectResponse
    {
        $holiday->delete();

        return back()->with('status', 'Holiday removed.');
    }
}
