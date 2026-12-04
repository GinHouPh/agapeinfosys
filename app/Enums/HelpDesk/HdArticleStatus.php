<?php

namespace App\Enums\HelpDesk;

enum HdArticleStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Published',
            self::Archived => 'Archived',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Published => 'badge--on',
            self::Draft => 'badge--warn',
            self::Archived => 'badge--off',
        };
    }
}
