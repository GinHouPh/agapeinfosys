<?php

namespace App\Enums\HelpDesk;

enum HdAgreementStatus: string
{
    case FirstResponseDue = 'first_response_due';
    case ResolutionDue = 'resolution_due';
    case Fulfilled = 'fulfilled';
    case Failed = 'failed';
    case Paused = 'paused';

    public function label(): string
    {
        return match ($this) {
            self::FirstResponseDue => 'First Response Due',
            self::ResolutionDue => 'Resolution Due',
            self::Fulfilled => 'Fulfilled',
            self::Failed => 'Failed',
            self::Paused => 'Paused',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Fulfilled => 'badge--on',
            self::Failed => 'badge--off',
            default => 'badge--warn',
        };
    }
}
