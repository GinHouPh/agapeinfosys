<?php

namespace App\Http\Controllers\Admin\Drive;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContract;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmProject;
use App\Models\Drive\DriveItem;
use App\Models\Drive\DrivePermission;
use App\Models\Drive\DriveShareLink;
use App\Models\Drive\DriveTeam;
use App\Models\User;
use App\Services\Drive\DriveActivityService;
use App\Services\Drive\DrivePermissionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DriveShareController extends Controller
{
    public function __construct(
        private readonly DrivePermissionService $permissions,
        private readonly DriveActivityService $activity,
    ) {}

    public function show(Request $request, DriveItem $item): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canShare($user, $item), 403);

        $item->load([
            'permissions.user',
            'permissions.team',
            'shareLinks' => fn ($q) => $q->latest('id'),
            'crmLinks',
            'activityLogs' => fn ($q) => $q->with('user')->latest('id')->limit(30),
        ]);

        return view('admin.drive.share', [
            'item' => $item,
            'users' => User::query()->where('id', '!=', $item->owner_id)->orderBy('name')->get(['id', 'name', 'email']),
            'teams' => DriveTeam::query()->where('is_personal', false)->orderBy('name')->get(['id', 'name']),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'projects' => CrmProject::query()->orderByDesc('id')->get(['id', 'name']),
            'deals' => CrmDeal::query()->orderByDesc('id')->get(['id', 'title']),
            'contracts' => CrmContract::query()->orderByDesc('id')->get(['id', 'title']),
        ]);
    }

    public function storePermission(Request $request, DriveItem $item): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canShare($user, $item), 403);

        $validated = $request->validate([
            'target_type' => ['required', 'in:user,team'],
            'user_id' => ['required_if:target_type,user', 'nullable', 'exists:users,id'],
            'drive_team_id' => ['required_if:target_type,team', 'nullable', 'exists:drive_teams,id'],
            'can_read' => ['nullable', 'boolean'],
            'can_comment' => ['nullable', 'boolean'],
            'can_write' => ['nullable', 'boolean'],
            'can_upload' => ['nullable', 'boolean'],
            'can_share' => ['nullable', 'boolean'],
        ]);

        $match = $validated['target_type'] === 'user'
            ? ['drive_item_id' => $item->id, 'user_id' => $validated['user_id'], 'drive_team_id' => null]
            : ['drive_item_id' => $item->id, 'user_id' => null, 'drive_team_id' => $validated['drive_team_id']];

        DrivePermission::query()->updateOrCreate($match, [
            'granted_by' => $user->id,
            'can_read' => (bool) ($validated['can_read'] ?? true),
            'can_comment' => (bool) ($validated['can_comment'] ?? false),
            'can_write' => (bool) ($validated['can_write'] ?? false),
            'can_upload' => (bool) ($validated['can_upload'] ?? false),
            'can_share' => (bool) ($validated['can_share'] ?? false),
        ]);

        $this->activity->log($item, $user, 'share_add', null, $validated['target_type']);

        return back()->with('status', 'Sharing permissions updated.');
    }

    public function destroyPermission(Request $request, DriveItem $item, DrivePermission $permission): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canShare($user, $item), 403);
        abort_if($permission->drive_item_id !== $item->id, 404);

        $permission->delete();
        $this->activity->log($item, $user, 'share_remove');

        return back()->with('status', 'Access removed.');
    }

    public function storeLink(Request $request, DriveItem $item): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canShare($user, $item), 403);

        $validated = $request->validate([
            'access_level' => ['required', 'in:view,download,comment,edit'],
            'password' => ['nullable', 'string', 'min:4', 'max:100'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        DriveShareLink::query()->create([
            'drive_item_id' => $item->id,
            'created_by' => $user->id,
            'access_level' => $validated['access_level'],
            'password_hash' => ! empty($validated['password']) ? Hash::make($validated['password']) : null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => true,
        ]);

        $this->activity->log($item, $user, 'share_add', null, 'public_link:'.$validated['access_level']);

        return back()->with('status', 'Public share link created.');
    }

    public function destroyLink(Request $request, DriveItem $item, DriveShareLink $link): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->permissions->canShare($user, $item), 403);
        abort_if($link->drive_item_id !== $item->id, 404);

        $link->update(['is_active' => false]);
        $this->activity->log($item, $user, 'share_remove', null, 'public_link');

        return back()->with('status', 'Share link deactivated.');
    }
}
