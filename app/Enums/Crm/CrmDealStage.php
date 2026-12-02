<?php

namespace App\Enums\Crm;

enum CrmDealStage: string
{
    case NewOpportunity = 'new_opportunity';
    case InitialContact = 'initial_contact';
    case Discovery = 'discovery';
    case Qualified = 'qualified';
    case ProposalSent = 'proposal_sent';
    case Negotiation = 'negotiation';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::NewOpportunity => 'New Opportunity',
            self::InitialContact => 'Initial Contact',
            self::Discovery => 'Discovery',
            self::Qualified => 'Qualified',
            self::ProposalSent => 'Proposal Sent',
            self::Negotiation => 'Negotiation',
            self::Won => 'Won',
            self::Lost => 'Lost',
        };
    }

    public function defaultProbability(): int
    {
        return match ($this) {
            self::NewOpportunity => 10,
            self::InitialContact => 20,
            self::Discovery => 35,
            self::Qualified => 50,
            self::ProposalSent => 65,
            self::Negotiation => 80,
            self::Won => 100,
            self::Lost => 0,
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Won, self::Negotiation, self::ProposalSent => 'badge--on',
            default => 'badge--off',
        };
    }
}
