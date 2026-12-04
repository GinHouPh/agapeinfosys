<?php

namespace App\Http\Controllers\Admin\Drive;

use App\Enums\Drive\DriveTeamRole;
use App\Http\Controllers\Controller;
use App\Models\Drive\DriveTeam;
use App\Models\Drive\DriveTeamMember;
use App\Models\User;
use App\Services\Drive\DrivePermissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DriveTeamController extends Controller
{
    public function __construct(
        private readonly DrivePermissionService $permissions,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $teams = DriveTeam::query()
            ->with(['owner', 'members.user'])
            ->where('is_personal', false)
            ->when(! $user->is_admin, function ($query) use ($user): void {
                $query->where('owner_id', $user->id)
                    ->orWhere('is_public', true)
                    ->orWhereHas('members', fn ($m) => $m->where('user_id', $user->id));
            })
            ->orderBy('name')
            ->get();

        $users = User::query()->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.drive.teams', [
            'teams' => $teams,
            'users' => $users,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'quota_mb' => ['nullable', 'integer', 'min:100', 'max:1048576'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        $quotaBytes = ((int) ($validated['quota_mb'] ?? 5120)) * 1048576;

        $team = DriveTeam::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(5)),
            'owner_id' => $user->id,
            'is_personal' => false,
            'is_public' => (bool) ($validated['is_public'] ?? false),
            'storage_used_bytes' => 0,
            'quota_bytes' => $quotaBytes,
        ]);

        DriveTeamMember::query()->create([
            'drive_team_id' => $team->id,
            'user_id' => $user->id,
            'role' => DriveTeamRole::Owner,
        ]);

        return back()->with('status', 'Team workspace created.');
    }

    public function addMember(Request $request, DriveTeam $team): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canManageTeam($user, $team), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'role' => ['required', 'in:admin,member,viewer'],
        ]);

        DriveTeamMember::query()->updateOrCreate(
            ['drive_team_id' => $team->id, 'user_id' => $validated['user_id']],
            ['role' => $validated['role']],
        );

        return back()->with('status', 'Team member updated.');
    }

    public function removeMember(Request $request, DriveTeam $team, DriveTeamMember $member): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canManageTeam($user, $team), 403);
        abort_if($member->drive_team_id !== $team->id, 404);
        abort_if($member->user_id === $team->owner_id, 422, 'Cannot remove the team owner.');

        $member->delete();

        return back()->with('status', 'Team member removed.');
    }

    public function updateQuota(Request $request, DriveTeam $team): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->is_admin || $user->hasPermission('drive.quotas.manage'), 403);

        $validated = $request->validate([
            'quota_mb' => ['required', 'integer', 'min:100', 'max:1048576'],
        ]);

        $team->update([
            'quota_bytes' => (int) $validated['quota_mb'] * 1048576,
        ]);

        return back()->with('status', 'Storage quota updated.');
    }

    private function canManageTeam(User $user, DriveTeam $team): bool
    {
        if ($user->is_admin || $team->owner_id === $user->id) {
            return true;
        }

        $member = DriveTeamMember::query()
            ->where('drive_team_id', $team->id)
            ->where('user_id', $user->id)
            ->first();

        return $member !== null && $member->role->canManageMembers();
    }
}
