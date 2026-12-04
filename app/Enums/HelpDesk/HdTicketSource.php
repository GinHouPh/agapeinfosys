<?php

namespace App\Enums\HelpDesk;

enum HdTicketSource: string
{
    case Portal = 'portal';
    case Email = 'email';
    case Api = 'api';

    public function label(): string
    {
        return match ($this) {
            self::Portal => 'Customer Portal',
            self::Email => 'Email',
            self::Api => 'API / Form',
        };
    }
}
