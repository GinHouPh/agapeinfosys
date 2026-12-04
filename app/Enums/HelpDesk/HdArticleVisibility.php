<?php

namespace App\Enums\HelpDesk;

enum HdArticleVisibility: string
{
    case Public = 'public';
    case Customers = 'customers';
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Public',
            self::Customers => 'Customers Only',
            self::Private => 'Agents Only',
        };
    }
}
