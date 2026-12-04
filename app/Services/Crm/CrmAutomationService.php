<?php

namespace App\Services\Crm;

use App\Enums\Crm\CrmPriority;
use App\Enums\Crm\CrmProjectStatus;
use App\Models\Crm\CrmAutomationRule;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmInvoice;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmNotification;
use App\Models\Crm\CrmProject;
use App\Models\Crm\CrmTicket;
use App\Models\User;

class CrmAutomationService
{
    public function __construct(private readonly CrmAssignmentService $assignment) {}

    public function handleLeadCreated(CrmLead $lead): void
    {
        $this->assignment->assignIfApplicable($lead, 'lead');

        $rule = CrmAutomationRule::query()
            ->where('trigger_event', 'lead.created')
            ->where('is_active', true)
            ->first();

        if (! $rule) {
            return;
        }

        $this->notifyAdmins(
            category: 'lead',
            title: "New Lead: {$lead->full_name}",
            body: $lead->company_name ? "Company: {$lead->company_name}" : ($lead->email ?: 'New website inquiry'),
            actionUrl: route('admin.crm.leads.show', $lead),
        );

        $rule->update(['last_triggered_at' => now()]);
    }

    public function handleDealWon(CrmDeal $deal): ?CrmProject
    {
        $rule = CrmAutomationRule::query()
            ->where('trigger_event', 'deal.won')
            ->where('is_active', true)
            ->first();

        if (! $rule) {
            return null;
        }

        $project = null;
        $config = $rule->config ?? [];

        if (($config['auto_create_project'] ?? false) && ! $deal->projects()->exists()) {
            $project = CrmProject::query()->create([
                'name' => $deal->title,
                'company_id' => $deal->company_id,
                'contact_id' => $deal->contact_id,
                'deal_id' => $deal->id,
                'manager_id' => $deal->owner_id,
                'status' => CrmProjectStatus::Upcoming,
                'priority' => $deal->priority ?? CrmPriority::Medium,
                'budget' => $deal->value,
                'currency' => $deal->currency,
                'start_date' => now()->toDateString(),
                'description' => $deal->description,
            ]);
        }

        if ($config['notify_admins'] ?? true) {
            $this->notifyAdmins(
                category: 'deal',
                title: "Deal Won: {$deal->title}",
                body: "Value: {$deal->currency} ".number_format((float) $deal->value, 2),
                actionUrl: route('admin.crm.deals.show', $deal),
            );
        }

        $rule->update(['last_triggered_at' => now()]);

        return $project;
    }

    public function handleInvoicePaid(CrmInvoice $invoice): void
    {
        $rule = CrmAutomationRule::query()
            ->where('trigger_event', 'invoice.paid')
            ->where('is_active', true)
            ->first();

        if (! $rule) {
            return;
        }

        $this->notifyAdmins(
            category: 'invoice',
            title: "Invoice Paid: {$invoice->invoice_number}",
            body: "Total: {$invoice->currency} ".number_format((float) $invoice->total, 2),
            actionUrl: route('admin.crm.invoices.show', $invoice),
        );

        $rule->update(['last_triggered_at' => now()]);
    }

    public function handleTicketCreated(CrmTicket $ticket): void
    {
        $this->assignment->assignIfApplicable($ticket, 'ticket');

        $rule = CrmAutomationRule::query()
            ->where('trigger_event', 'ticket.created')
            ->where('is_active', true)
            ->first();

        if (! $rule) {
            return;
        }

        $this->notifyAdmins(
            category: 'ticket',
            title: "New Support Ticket: {$ticket->ticket_number}",
            body: $ticket->subject,
            actionUrl: route('admin.crm.tickets.show', $ticket),
        );

        $rule->update(['last_triggered_at' => now()]);
    }

    public function notifyAdmins(string $category, string $title, ?string $body = null, ?string $actionUrl = null): void
    {
        $admins = User::query()->where('is_admin', true)->pluck('id');

        foreach ($admins as $userId) {
            CrmNotification::query()->create([
                'user_id' => $userId,
                'category' => $category,
                'title' => $title,
                'body' => $body,
                'action_url' => $actionUrl,
            ]);
        }
    }
}
