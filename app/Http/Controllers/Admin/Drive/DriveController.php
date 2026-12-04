<?php

namespace App\Http\Controllers\Admin\Drive;

use App\Http\Controllers\Controller;
use App\Models\Drive\DriveFavourite;
use App\Models\Drive\DriveItem;
use App\Models\Drive\DrivePermission;
use App\Models\Drive\DriveRecent;
use App\Models\Drive\DriveTeam;
use App\Models\Drive\DriveTeamMember;
use App\Models\User;
use App\Services\Drive\DrivePermissionService;
use App\Services\Drive\DriveStorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DriveController extends Controller
{
    public function __construct(
        private readonly DriveStorageService $storage,
        private readonly DrivePermissionService $permissions,
    ) {}

    public function index(Request $request, ?DriveItem $folder = null): View
    {
        /** @var User $user */
        $user = $request->user();
        $team = $this->resolveActiveTeam($request, $user, $folder);

        abort_unless($this->permissions->canAccessTeam($user, $team), 403);

        if ($folder !== null) {
            abort_if($folder->is_trashed || ! $folder->isFolder(), 404);
            abort_unless($this->permissions->canRead($user, $folder), 403);
        }

        $search = trim((string) $request->query('q', ''));
        $sort = (string) $request->query('sort', 'name');

        $query = DriveItem::query()
            ->with(['owner', 'document', 'shareLinks' => fn ($q) => $q->where('is_active', true)])
            ->where('drive_team_id', $team->id)
            ->where('is_trashed', false);

        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        } else {
            $query->where('parent_id', $folder?->id);
        }

        $query->orderByRaw("CASE WHEN type = 'folder' THEN 0 ELSE 1 END");
        match ($sort) {
            'size' => $query->orderByDesc('size_bytes'),
            'updated' => $query->orderByDesc('updated_at'),
            default => $query->orderBy('name'),
        };

        $items = $query->paginate(40)->withQueryString();

        return $this->renderExplorer($user, [
            'mode' => 'workspace',
            'heading' => $folder?->name ?? $team->name,
            'team' => $team,
            'folder' => $folder,
            'breadcrumbs' => $folder !== null ? $folder->breadcrumbs() : [],
            'items' => $items,
            'search' => $search,
            'sort' => $sort,
            'canWrite' => $folder !== null
                ? $this->permissions->canWrite($user, $folder)
                : $this->permissions->canWriteInTeam($user, $team),
            'canUpload' => $folder !== null
                ? $this->permissions->canUpload($user, $folder)
                : $this->permissions->canWriteInTeam($user, $team),
        ]);
    }

    public function shared(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $team = $this->storage->personalTeamFor($user);

        $userTeamIds = DriveTeamMember::query()
            ->where('user_id', $user->id)
            ->pluck('drive_team_id')
            ->all();

        $sharedItemIds = DrivePermission::query()
            ->where('can_read', true)
            ->where(function ($q) use ($user, $userTeamIds): void {
                $q->where('user_id', $user->id);
                if ($userTeamIds !== []) {
                    $q->orWhereIn('drive_team_id', $userTeamIds);
                }
            })
            ->pluck('drive_item_id')
            ->unique()
            ->all();

        $items = DriveItem::query()
            ->with(['owner', 'team', 'document'])
            ->whereIn('id', $sharedItemIds)
            ->where('owner_id', '!=', $user->id)
            ->where('is_trashed', false)
            ->orderByDesc('updated_at')
            ->paginate(40)
            ->withQueryString();

        return $this->renderExplorer($user, [
            'mode' => 'shared',
            'heading' => 'Shared with Me',
            'team' => $team,
            'folder' => null,
            'breadcrumbs' => [],
            'items' => $items,
            'search' => '',
            'sort' => 'updated',
            'canWrite' => false,
            'canUpload' => false,
        ]);
    }

    public function favourites(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $team = $this->storage->personalTeamFor($user);

        $favIds = DriveFavourite::query()
            ->where('user_id', $user->id)
            ->pluck('drive_item_id')
            ->all();

        $items = DriveItem::query()
            ->with(['owner', 'team', 'document'])
            ->whereIn('id', $favIds)
            ->where('is_trashed', false)
            ->orderBy('name')
            ->paginate(40)
            ->withQueryString();

        return $this->renderExplorer($user, [
            'mode' => 'favourites',
            'heading' => 'Favourites',
            'team' => $team,
            'folder' => null,
            'breadcrumbs' => [],
            'items' => $items,
            'search' => '',
            'sort' => 'name',
            'canWrite' => false,
            'canUpload' => false,
        ]);
    }

    public function recents(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $team = $this->storage->personalTeamFor($user);

        $recentIds = DriveRecent::query()
            ->where('user_id', $user->id)
            ->orderByDesc('opened_at')
            ->limit(50)
            ->pluck('drive_item_id')
            ->all();

        $items = DriveItem::query()
            ->with(['owner', 'team', 'document'])
            ->whereIn('id', $recentIds)
            ->where('is_trashed', false)
            ->orderByDesc('last_accessed_at')
            ->paginate(40)
            ->withQueryString();

        return $this->renderExplorer($user, [
            'mode' => 'recents',
            'heading' => 'Recents',
            'team' => $team,
            'folder' => null,
            'breadcrumbs' => [],
            'items' => $items,
            'search' => '',
            'sort' => 'updated',
            'canWrite' => false,
            'canUpload' => false,
        ]);
    }

    public function trash(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $team = $this->storage->personalTeamFor($user);

        $accessibleTeamIds = DriveTeamMember::query()
            ->where('user_id', $user->id)
            ->pluck('drive_team_id')
            ->push($team->id)
            ->unique()
            ->all();

        $items = DriveItem::query()
            ->with(['owner', 'team', 'trashedByUser'])
            ->whereIn('drive_team_id', $accessibleTeamIds)
            ->where('is_trashed', true)
            ->orderByDesc('trashed_at')
            ->paginate(40)
            ->withQueryString();

        return $this->renderExplorer($user, [
            'mode' => 'trash',
            'heading' => 'Trash',
            'team' => $team,
            'folder' => null,
            'breadcrumbs' => [],
            'items' => $items,
            'search' => '',
            'sort' => 'updated',
            'canWrite' => true,
            'canUpload' => false,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function renderExplorer(User $user, array $data): View
    {
        $favouriteIds = DriveFavourite::query()
            ->where('user_id', $user->id)
            ->pluck('drive_item_id')
            ->all();

        $teams = DriveTeam::query()
            ->where('owner_id', $user->id)
            ->orWhereHas('members', fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('is_personal')
            ->orderBy('name')
            ->get();

        $folders = DriveItem::query()
            ->where('drive_team_id', $data['team']->id)
            ->where('type', 'folder')
            ->where('is_trashed', false)
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        $users = User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('admin.drive.index', array_merge($data, [
            'favouriteIds' => $favouriteIds,
            'teams' => $teams,
            'folders' => $folders,
            'users' => $users,
        ]));
    }

    private function resolveActiveTeam(Request $request, User $user, ?DriveItem $folder): DriveTeam
    {
        if ($folder !== null) {
            return $folder->team;
        }

        $teamId = $request->integer('team');
        if ($teamId > 0) {
            $team = DriveTeam::query()->find($teamId);
            if ($team !== null) {
                return $team;
            }
        }

        return $this->storage->personalTeamFor($user);
    }
}
