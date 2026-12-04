<?php

namespace App\Enums\HelpDesk;

enum HdSavedReplyScope: string
{
    case Global = 'global';
    case Team = 'team';
    case Personal = 'personal';

    public function label(): string
    {
        return match ($this) {
            self::Global => 'Global',
            self::Team => 'Team',
            self::Personal => 'Personal',
        };
    }
}
