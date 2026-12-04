<?php

namespace Database\Seeders;

use App\Models\Crm\CrmAutomationRule;
use App\Models\Crm\CrmEmailTemplate;
use App\Models\Crm\CrmSlaPolicy;
use Illuminate\Database\Seeder;

class CrmSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'slug' => 'initial-inquiry-response',
                'name' => 'Initial Inquiry Response',
                'category' => 'leads',
                'subject' => 'Thank you for contacting Agape Infosys',
                'body' => "Hi {{name}},\n\nThank you for reaching out to Agape Infosys regarding {{service}}. Our team has received your inquiry and will get back to you within 1 business day.\n\nBest regards,\nAgape Infosys Team",
            ],
            [
                'slug' => 'lead-follow-up',
                'name' => 'Lead Follow-up',
                'category' => 'leads',
                'subject' => 'Following up on your inquiry — Agape Infosys',
                'body' => "Hi {{name}},\n\nI wanted to follow up on our recent conversation regarding your project requirements. Please let us know a convenient time for a quick discovery call.\n\nBest regards,\nAgape Infosys Team",
            ],
            [
                'slug' => 'quotation-submission',
                'name' => 'Quotation Submission',
                'category' => 'quotations',
                'subject' => 'Quotation {{quotation_number}} from Agape Infosys',
                'body' => "Hi {{name}},\n\nPlease find attached/linked your quotation {{quotation_number}} for your review. You can also view and accept it directly from your Client Portal.\n\nBest regards,\nAgape Infosys Team",
            ],
            [
                'slug' => 'payment-reminder',
                'name' => 'Payment Reminder',
                'category' => 'invoices',
                'subject' => 'Payment Reminder: Invoice {{invoice_number}}',
                'body' => "Hi {{name}},\n\nThis is a friendly reminder that invoice {{invoice_number}} is due for payment. Please reach out if you have any questions.\n\nBest regards,\nAgape Infosys Finance Team",
            ],
        ];

        foreach ($templates as $template) {
            CrmEmailTemplate::query()->updateOrCreate(
                ['slug' => $template['slug']],
                $template,
            );
        }

        $rules = [
            [
                'trigger_event' => 'lead.created',
                'name' => 'Notify admins when a new lead is captured',
                'is_active' => true,
                'config' => ['notify_admins' => true],
            ],
            [
                'trigger_event' => 'deal.won',
                'name' => 'Auto-create client project when a deal is marked Won',
                'is_active' => true,
                'config' => ['auto_create_project' => true, 'notify_admins' => true],
            ],
            [
                'trigger_event' => 'invoice.paid',
                'name' => 'Notify admins when an invoice payment is recorded',
                'is_active' => true,
                'config' => ['notify_admins' => true],
            ],
            [
                'trigger_event' => 'ticket.created',
                'name' => 'Notify support team when a new ticket is opened',
                'is_active' => true,
                'config' => ['notify_admins' => true],
            ],
        ];

        foreach ($rules as $rule) {
            CrmAutomationRule::query()->updateOrCreate(
                ['trigger_event' => $rule['trigger_event']],
                $rule,
            );
        }

        $slas = [
            ['name' => 'Lead High Priority Response', 'target_type' => 'lead', 'priority' => 'high', 'first_response_minutes' => 120, 'resolution_minutes' => 1440],
            ['name' => 'Lead Standard Response', 'target_type' => 'lead', 'priority' => 'medium', 'first_response_minutes' => 480, 'resolution_minutes' => 2880],
            ['name' => 'Support Urgent SLA', 'target_type' => 'ticket', 'priority' => 'urgent', 'first_response_minutes' => 30, 'resolution_minutes' => 240],
            ['name' => 'Support Standard SLA', 'target_type' => 'ticket', 'priority' => 'medium', 'first_response_minutes' => 240, 'resolution_minutes' => 1440],
        ];

        foreach ($slas as $sla) {
            CrmSlaPolicy::query()->updateOrCreate(
                ['name' => $sla['name']],
                $sla,
            );
        }
    }
}
