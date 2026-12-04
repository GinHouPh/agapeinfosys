<?php

namespace App\Http\Controllers\Admin\HelpDesk;

use App\Enums\HelpDesk\HdAgentAvailability;
use App\Http\Controllers\Controller;
use App\Models\HelpDesk\HdAgent;
use App\Models\HelpDesk\HdTeam;
use App\Models\User;
use App\Services\HelpDesk\HdAssignmentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class HelpDeskTeamController extends Controller
{
    public function __construct(private readonly HdAssignmentService $assignment) {}

    public function index(): View
    {
        $teams = HdTeam::query()
            ->with('members:id,name,email')
            ->withCount('tickets')
            ->orderBy('name')
            ->get();

        $users = User::query()
            ->where('is_admin', true)
            ->orWhereHas('roles')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $agents = HdAgent::query()->get()->keyBy('user_id');

        return view('admin.helpdesk.teams.index', [
            'teams' => $teams,
            'users' => $users,
            'agents' => $agents,
            'availabilities' => HdAgentAvailability::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:hd_teams,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'assignment_strategy' => ['required', 'in:round_robin,least_loaded'],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $team = HdTeam::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'assignment_strategy' => $validated['assignment_strategy'],
        ]);

        if (! empty($validated['member_ids'])) {
            $team->members()->sync($validated['member_ids']);
        }

        return back()->with('status', "Team \"{$team->name}\" created.");
    }

    public function syncMembers(Request $request, HdTeam $team): RedirectResponse
    {
        $validated = $request->validate([
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', 'exists:users,id'],
            'assignment_strategy' => ['nullable', 'in:round_robin,least_loaded'],
        ]);

        $team->members()->sync($validated['member_ids'] ?? []);
        if (! empty($validated['assignment_strategy'])) {
            $team->update(['assignment_strategy' => $validated['assignment_strategy']]);
        }

        return back()->with('status', "Updated members for {$team->name}.");
    }

    public function updateAvailability(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'availability' => ['required', Rule::enum(HdAgentAvailability::class)],
            'expires_at' => ['nullable', 'date'],
        ]);

        $availability = HdAgentAvailability::from($validated['availability']);
        $expiresAt = ! empty($validated['expires_at']) ? Carbon::parse($validated['expires_at']) : null;

        $this->assignment->setAgentAvailability($user, $availability, $expiresAt, $request->user());

        return back()->with('status', "{$user->name} is now {$availability->label()}.");
    }

    public function destroy(HdTeam $team): RedirectResponse
    {
        $team->delete();

        return back()->with('status', 'Team deleted.');
    }
}
