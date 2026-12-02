<?php

namespace App\Enums\Crm;

enum CrmProposalStatus: string
{
    case Draft = 'draft';
    case InternalReview = 'internal_review';
    case Approved = 'approved';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::InternalReview => 'Internal Review',
            self::Approved => 'Approved',
            self::Sent => 'Sent',
            self::Accepted => 'Accepted',
            self::Rejected => 'Rejected',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Accepted, self::Approved, self::Sent => 'badge--on',
            default => 'badge--off',
        };
    }
}
