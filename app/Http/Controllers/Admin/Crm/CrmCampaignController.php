<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Enums\Crm\CrmLeadStatus;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCampaign;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CrmCampaignController extends Controller
{
    public function index(): View
    {
        $campaigns = CrmCampaign::query()
            ->with('owner')
            ->withCount([
                'leads',
                'leads as qualified_leads_count' => fn ($q) => $q->where('status', CrmLeadStatus::Qualified->value),
                'leads as converted_leads_count' => fn ($q) => $q->where('status', CrmLeadStatus::Converted->value),
            ])
            ->latest('id')
            ->paginate(15);

        return view('admin.crm.campaigns.index', compact('campaigns'));
    }

    public function create(): View
    {
        return view('admin.crm.campaigns.form', [
            'campaign' => new CrmCampaign(['type' => 'email', 'status' => 'draft', 'budget' => 0]),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $campaign = CrmCampaign::query()->create($this->validated($request));

        return redirect()
            ->route('admin.crm.campaigns.index')
            ->with('status', 'Campaign created.');
    }

    public function edit(CrmCampaign $campaign): View
    {
        return view('admin.crm.campaigns.form', [
            'campaign' => $campaign,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, CrmCampaign $campaign): RedirectResponse
    {
        $campaign->update($this->validated($request, $campaign->id));

        return redirect()
            ->route('admin.crm.campaigns.index')
            ->with('status', 'Campaign updated.');
    }

    public function destroy(CrmCampaign $campaign): RedirectResponse
    {
        $campaign->delete();

        return redirect()
            ->route('admin.crm.campaigns.index')
            ->with('status', 'Campaign deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:40', 'unique:crm_campaigns,code,'.($ignoreId ?? 'NULL')],
            'type' => ['required', 'string', 'max:60'],
            'status' => ['required', 'in:draft,active,paused,completed'],
            'budget' => ['required', 'numeric', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'target_audience' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'owner_id' => ['nullable', 'exists:users,id'],
        ]);
    }
}
