<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Enums\Crm\CrmDealStage;
use App\Enums\Crm\CrmDealStatus;
use App\Enums\Crm\CrmPriority;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCampaign;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmDeal;
use App\Models\Service;
use App\Models\User;
use App\Services\Crm\CrmAutomationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CrmDealController extends Controller
{
    public function __construct(private readonly CrmAutomationService $automation) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $stage = CrmDealStage::tryFrom((string) $request->query('stage', ''));
        $status = CrmDealStatus::tryFrom((string) $request->query('status', ''));

        $deals = CrmDeal::query()
            ->with(['company', 'contact', 'owner', 'service'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('deal_code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            })
            ->when($stage !== null, fn ($q) => $q->where('stage', $stage->value))
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $openDeals = CrmDeal::query()->where('status', CrmDealStatus::Open)->get(['value', 'probability']);
        $pipelineValue = $openDeals->sum('value');
        $weightedValue = $openDeals->sum(fn (CrmDeal $deal): float => (float) $deal->value * ($deal->probability / 100));

        $summary = [
            'total' => CrmDeal::query()->count(),
            'open' => $openDeals->count(),
            'won' => CrmDeal::query()->where('status', CrmDealStatus::Won)->count(),
            'pipeline_value' => $pipelineValue,
            'weighted_value' => round($weightedValue, 2),
        ];

        return view('admin.crm.deals.index', [
            'deals' => $deals,
            'summary' => $summary,
            'stages' => CrmDealStage::cases(),
            'statuses' => CrmDealStatus::cases(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'search' => $search,
            'stage' => $stage,
            'status' => $status,
        ]);
    }

    public function pipeline(): View
    {
        $dealsByStage = CrmDeal::query()
            ->with(['company', 'owner'])
            ->latest('id')
            ->get()
            ->groupBy(fn (CrmDeal $deal): string => $deal->stage->value);

        return view('admin.crm.deals.pipeline', [
            'stages' => CrmDealStage::cases(),
            'dealsByStage' => $dealsByStage,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.crm.deals.form', [
            'deal' => new CrmDeal([
                'company_id' => $request->query('company_id'),
                'contact_id' => $request->query('contact_id'),
                'stage' => CrmDealStage::NewOpportunity,
                'status' => CrmDealStatus::Open,
                'probability' => 10,
                'currency' => 'INR',
                'priority' => CrmPriority::Medium,
            ]),
            'stages' => CrmDealStage::cases(),
            'statuses' => CrmDealStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'services' => Service::query()->orderBy('title')->get(['id', 'title']),
            'campaigns' => CrmCampaign::query()->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $deal = CrmDeal::query()->create($validated);

        if ($deal->status === CrmDealStatus::Won) {
            $this->automation->handleDealWon($deal);
        }

        return redirect()
            ->route('admin.crm.deals.show', $deal)
            ->with('status', 'Deal created.');
    }

    public function show(CrmDeal $deal): View
    {
        $deal->load(['company', 'contact', 'lead', 'service', 'campaign', 'owner', 'quotations', 'proposals', 'contracts', 'projects', 'activities.assignee', 'communications.sender', 'crmNotes.creator', 'statusLogs.changer']);

        return view('admin.crm.deals.show', [
            'deal' => $deal,
            'stages' => CrmDealStage::cases(),
        ]);
    }

    public function edit(CrmDeal $deal): View
    {
        return view('admin.crm.deals.form', [
            'deal' => $deal,
            'stages' => CrmDealStage::cases(),
            'statuses' => CrmDealStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'services' => Service::query()->orderBy('title')->get(['id', 'title']),
            'campaigns' => CrmCampaign::query()->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, CrmDeal $deal): RedirectResponse
    {
        $wasWon = $deal->status === CrmDealStatus::Won;
        $validated = $this->validated($request);
        $deal->update($validated);

        if (! $wasWon && $deal->status === CrmDealStatus::Won) {
            $this->automation->handleDealWon($deal);
        }

        return redirect()
            ->route('admin.crm.deals.show', $deal)
            ->with('status', 'Deal updated.');
    }

    public function updateStage(Request $request, CrmDeal $deal): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'stage' => ['required', Rule::enum(CrmDealStage::class)],
        ]);

        $newStage = CrmDealStage::from($validated['stage']);
        $wasWon = $deal->status === CrmDealStatus::Won;

        $status = match ($newStage) {
            CrmDealStage::Won => CrmDealStatus::Won,
            CrmDealStage::Lost => CrmDealStatus::Lost,
            default => CrmDealStatus::Open,
        };

        $deal->update([
            'stage' => $newStage,
            'status' => $status,
            'probability' => $newStage->defaultProbability(),
            'closed_at' => in_array($status, [CrmDealStatus::Won, CrmDealStatus::Lost], true) ? now() : null,
        ]);

        if (! $wasWon && $status === CrmDealStatus::Won) {
            $this->automation->handleDealWon($deal);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'stage' => $newStage->value, 'status' => $status->value]);
        }

        return back()->with('status', "Deal moved to {$newStage->label()}.");
    }

    public function destroy(CrmDeal $deal): RedirectResponse
    {
        $deal->delete();

        return redirect()
            ->route('admin.crm.deals.index')
            ->with('status', 'Deal archived.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:crm_deals,id'],
            'action' => ['required', 'in:assign,stage,delete'],
            'owner_id' => ['nullable', 'exists:users,id'],
            'stage' => ['nullable', Rule::enum(CrmDealStage::class)],
        ]);

        $query = CrmDeal::query()->whereIn('id', $validated['ids']);

        if ($validated['action'] === 'assign') {
            $query->update(['owner_id' => $validated['owner_id'] ?? null]);
        } elseif ($validated['action'] === 'stage' && ! empty($validated['stage'])) {
            $newStage = CrmDealStage::from($validated['stage']);
            foreach ($query->get() as $deal) {
                $deal->update([
                    'stage' => $newStage,
                    'probability' => $newStage->defaultProbability(),
                ]);
            }
        } elseif ($validated['action'] === 'delete') {
            $query->delete();
        }

        return back()->with('status', 'Bulk action applied to '.count($validated['ids']).' deals.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'company_id' => ['nullable', 'exists:crm_companies,id'],
            'contact_id' => ['nullable', 'exists:crm_contacts,id'],
            'service_id' => ['nullable', 'exists:services,id'],
            'campaign_id' => ['nullable', 'exists:crm_campaigns,id'],
            'stage' => ['required', Rule::enum(CrmDealStage::class)],
            'value' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:10'],
            'probability' => ['nullable', 'integer', 'min:0', 'max:100'],
            'expected_close_date' => ['nullable', 'date'],
            'lost_reason' => ['nullable', 'string', 'max:255'],
            'priority' => ['required', Rule::enum(CrmPriority::class)],
            'owner_id' => ['nullable', 'exists:users,id'],
            'description' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        $stage = CrmDealStage::from($data['stage']);
        $data['status'] = match ($stage) {
            CrmDealStage::Won => CrmDealStatus::Won->value,
            CrmDealStage::Lost => CrmDealStatus::Lost->value,
            default => CrmDealStatus::Open->value,
        };
        $data['probability'] = $data['probability'] ?? $stage->defaultProbability();
        if (in_array($stage, [CrmDealStage::Won, CrmDealStage::Lost], true)) {
            $data['closed_at'] = now();
        }

        return $data;
    }
}
