<?php

namespace App\Enums\Drive;

enum DriveTeamRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Member = 'member';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Member => 'Member',
            self::Viewer => 'Viewer',
        };
    }

    public function canManageMembers(): bool
    {
        return match ($this) {
            self::Owner, self::Admin => true,
            default => false,
        };
    }

    public function canWriteItems(): bool
    {
        return match ($this) {
            self::Owner, self::Admin, self::Member => true,
            self::Viewer => false,
        };
    }
}
