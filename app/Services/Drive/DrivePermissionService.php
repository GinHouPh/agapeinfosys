<?php

namespace App\Services\Drive;

use App\Enums\Drive\DriveTeamRole;
use App\Models\Drive\DriveItem;
use App\Models\Drive\DrivePermission;
use App\Models\Drive\DriveTeam;
use App\Models\Drive\DriveTeamMember;
use App\Models\User;

class DrivePermissionService
{
    /**
     * Resolve effective permissions for a user on a Drive item.
     *
     * @return array{read: bool, comment: bool, write: bool, upload: bool, share: bool}
     */
    public function resolve(User $user, DriveItem $item): array
    {
        if ($user->is_admin || $item->owner_id === $user->id) {
            return $this->fullAccess();
        }

        $team = $item->team;
        if ($team !== null) {
            if ($team->owner_id === $user->id) {
                return $this->fullAccess();
            }

            $membership = DriveTeamMember::query()
                ->where('drive_team_id', $team->id)
                ->where('user_id', $user->id)
                ->first();

            if ($membership !== null) {
                return $this->capabilitiesForTeamRole($membership->role);
            }
        }

        $userTeamIds = DriveTeamMember::query()
            ->where('user_id', $user->id)
            ->pluck('drive_team_id')
            ->all();

        $current = $item;
        $guard = 0;

        while ($current !== null && $guard < 30) {
            $direct = DrivePermission::query()
                ->where('drive_item_id', $current->id)
                ->where(function ($query) use ($user, $userTeamIds): void {
                    $query->where('user_id', $user->id);
                    if ($userTeamIds !== []) {
                        $query->orWhereIn('drive_team_id', $userTeamIds);
                    }
                })
                ->get();

            if ($direct->isNotEmpty()) {
                return [
                    'read' => $direct->contains(fn (DrivePermission $p): bool => $p->can_read),
                    'comment' => $direct->contains(fn (DrivePermission $p): bool => $p->can_comment),
                    'write' => $direct->contains(fn (DrivePermission $p): bool => $p->can_write),
                    'upload' => $direct->contains(fn (DrivePermission $p): bool => $p->can_upload),
                    'share' => $direct->contains(fn (DrivePermission $p): bool => $p->can_share),
                ];
            }

            $current = $current->parent;
            $guard++;
        }

        if ($team !== null && $team->is_public) {
            return [
                'read' => true,
                'comment' => false,
                'write' => false,
                'upload' => false,
                'share' => false,
            ];
        }

        return $this->noAccess();
    }

    public function canRead(User $user, DriveItem $item): bool
    {
        return $this->resolve($user, $item)['read'];
    }

    public function canComment(User $user, DriveItem $item): bool
    {
        return $this->resolve($user, $item)['comment'];
    }

    public function canWrite(User $user, DriveItem $item): bool
    {
        return $this->resolve($user, $item)['write'];
    }

    public function canUpload(User $user, DriveItem $item): bool
    {
        return $this->resolve($user, $item)['upload'];
    }

    public function canShare(User $user, DriveItem $item): bool
    {
        return $this->resolve($user, $item)['share'];
    }

    public function canAccessTeam(User $user, DriveTeam $team): bool
    {
        if ($user->is_admin || $team->owner_id === $user->id || $team->is_public) {
            return true;
        }

        return DriveTeamMember::query()
            ->where('drive_team_id', $team->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    public function canWriteInTeam(User $user, DriveTeam $team): bool
    {
        if ($user->is_admin || $team->owner_id === $user->id) {
            return true;
        }

        $membership = DriveTeamMember::query()
            ->where('drive_team_id', $team->id)
            ->where('user_id', $user->id)
            ->first();

        return $membership !== null && $membership->role->canWriteItems();
    }

    /**
     * @return array{read: bool, comment: bool, write: bool, upload: bool, share: bool}
     */
    private function capabilitiesForTeamRole(DriveTeamRole $role): array
    {
        return match ($role) {
            DriveTeamRole::Owner, DriveTeamRole::Admin => $this->fullAccess(),
            DriveTeamRole::Member => [
                'read' => true,
                'comment' => true,
                'write' => true,
                'upload' => true,
                'share' => true,
            ],
            DriveTeamRole::Viewer => [
                'read' => true,
                'comment' => true,
                'write' => false,
                'upload' => false,
                'share' => false,
            ],
        };
    }

    /**
     * @return array{read: bool, comment: bool, write: bool, upload: bool, share: bool}
     */
    private function fullAccess(): array
    {
        return [
            'read' => true,
            'comment' => true,
            'write' => true,
            'upload' => true,
            'share' => true,
        ];
    }

    /**
     * @return array{read: bool, comment: bool, write: bool, upload: bool, share: bool}
     */
    private function noAccess(): array
    {
        return [
            'read' => false,
            'comment' => false,
            'write' => false,
            'upload' => false,
            'share' => false,
        ];
    }
}
