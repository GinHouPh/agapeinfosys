<?php

namespace Database\Seeders;

use App\Enums\Crm\CrmPriority;
use App\Enums\HelpDesk\HdArticleStatus;
use App\Enums\HelpDesk\HdArticleVisibility;
use App\Enums\HelpDesk\HdSavedReplyScope;
use App\Models\HelpDesk\HdHolidayList;
use App\Models\HelpDesk\HdKbArticle;
use App\Models\HelpDesk\HdKbCategory;
use App\Models\HelpDesk\HdSavedReply;
use App\Models\HelpDesk\HdSetting;
use App\Models\HelpDesk\HdSlaPolicy;
use App\Models\HelpDesk\HdTeam;
use App\Models\HelpDesk\HdTicketTemplate;
use App\Models\HelpDesk\HdTicketType;
use App\Models\HelpDesk\HdTicketView;
use App\Models\User;
use Illuminate\Database\Seeder;

class HelpDeskSeeder extends Seeder
{
    public function run(): void
    {
        foreach (HdSetting::defaults() as $key => $value) {
            HdSetting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }

        $bugType = HdTicketType::query()->firstOrCreate(
            ['slug' => 'bug-report'],
            [
                'name' => 'Bug Report',
                'default_priority' => CrmPriority::High,
                'description' => 'Software defects, errors, or unexpected behavior.',
                'is_system' => true,
            ],
        );

        $questionType = HdTicketType::query()->firstOrCreate(
            ['slug' => 'question'],
            [
                'name' => 'Question',
                'default_priority' => CrmPriority::Medium,
                'description' => 'How-to questions, billing inquiries, and general support.',
                'is_system' => true,
            ],
        );

        HdTicketType::query()->firstOrCreate(
            ['slug' => 'feature-request'],
            [
                'name' => 'Feature Request',
                'default_priority' => CrmPriority::Low,
                'description' => 'Product enhancements and new capability requests.',
                'is_system' => true,
            ],
        );

        $defaultTemplate = HdTicketTemplate::query()->firstOrCreate(
            ['slug' => 'standard-support'],
            [
                'name' => 'Standard Support Request',
                'about' => 'General technical or account support request.',
                'description_template' => "Steps to reproduce / Context:\n\nExpected outcome:\n",
                'ticket_type_id' => $questionType->id,
                'default_priority' => CrmPriority::Medium,
                'is_default' => true,
            ],
        );

        if ($defaultTemplate->fields()->count() === 0) {
            $defaultTemplate->fields()->createMany([
                [
                    'field_key' => 'environment_url',
                    'label' => 'Affected URL / Environment',
                    'field_type' => 'text',
                    'placeholder' => 'https://app.example.com',
                    'is_required' => false,
                    'visible_to' => 'everyone',
                    'editable_after_creation' => true,
                    'sort_order' => 1,
                ],
                [
                    'field_key' => 'impact_level',
                    'label' => 'Business Impact',
                    'field_type' => 'select',
                    'options' => ['Minor inconvenience', 'Single user blocked', 'Team / Production impacted'],
                    'is_required' => false,
                    'visible_to' => 'everyone',
                    'editable_after_creation' => true,
                    'sort_order' => 2,
                ],
            ]);
        }

        $bugTemplate = HdTicketTemplate::query()->firstOrCreate(
            ['slug' => 'bug-report'],
            [
                'name' => 'Bug Report',
                'about' => 'Report a reproducible software bug or outage.',
                'description_template' => "1. Steps to reproduce:\n2. Expected result:\n3. Actual result:\n",
                'ticket_type_id' => $bugType->id,
                'default_priority' => CrmPriority::High,
                'is_default' => false,
            ],
        );

        if ($bugTemplate->fields()->count() === 0) {
            $bugTemplate->fields()->createMany([
                [
                    'field_key' => 'browser_os',
                    'label' => 'Browser / OS',
                    'field_type' => 'text',
                    'placeholder' => 'Chrome 130 / Windows 11',
                    'is_required' => false,
                    'visible_to' => 'everyone',
                    'editable_after_creation' => true,
                    'sort_order' => 1,
                ],
            ]);
        }

        $team = HdTeam::query()->firstOrCreate(
            ['slug' => 'engineering-support'],
            [
                'name' => 'Engineering Support',
                'description' => 'Primary technical support & incident response team.',
                'assignment_strategy' => 'round_robin',
            ],
        );

        $admin = User::query()->where('is_admin', true)->first();
        if ($admin && $team->members()->count() === 0) {
            $team->members()->syncWithoutDetaching([$admin->id => ['is_lead' => true]]);
        }

        $holidayList = HdHolidayList::query()->firstOrCreate(
            ['name' => 'Standard Business Calendar'],
            [
                'from_date' => now()->startOfYear()->toDateString(),
                'to_date' => now()->endOfYear()->toDateString(),
                'weekly_off' => 'sunday',
                'color' => '#ef4444',
            ],
        );

        $slaPolicy = HdSlaPolicy::query()->firstOrCreate(
            ['name' => 'Standard Support SLA'],
            [
                'holiday_list_id' => $holidayList->id,
                'is_default' => true,
                'rank' => 1,
                'default_priority' => CrmPriority::Medium,
                'apply_for_resolution' => true,
                'is_active' => true,
            ],
        );

        if ($slaPolicy->priorities()->count() === 0) {
            $slaPolicy->priorities()->createMany([
                ['priority' => 'urgent', 'first_response_minutes' => 30, 'resolution_minutes' => 240],
                ['priority' => 'high', 'first_response_minutes' => 120, 'resolution_minutes' => 480],
                ['priority' => 'medium', 'first_response_minutes' => 240, 'resolution_minutes' => 1440],
                ['priority' => 'low', 'first_response_minutes' => 480, 'resolution_minutes' => 2880],
            ]);
        }

        if ($slaPolicy->schedules()->count() === 0) {
            foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day) {
                $slaPolicy->schedules()->create([
                    'workday' => $day,
                    'start_time' => '09:00:00',
                    'end_time' => '18:00:00',
                    'break_start' => '13:00:00',
                    'break_end' => '14:00:00',
                    'is_working_day' => true,
                ]);
            }
            foreach (['saturday', 'sunday'] as $day) {
                $slaPolicy->schedules()->create([
                    'workday' => $day,
                    'start_time' => '09:00:00',
                    'end_time' => '18:00:00',
                    'is_working_day' => false,
                ]);
            }
        }

        HdSavedReply::query()->firstOrCreate(
            ['title' => 'Acknowledge & Investigating'],
            [
                'message' => "Hi {{customer.name}},\n\nThanks for reaching out regarding \"{{ticket.subject}}\" ({{ticket.number}}). Our engineering team is actively investigating this and will update you shortly.\n\nBest regards,\n{{agent.name}}",
                'scope' => HdSavedReplyScope::Global,
                'actions' => [
                    ['action_type' => 'set_status', 'value' => 'in_progress'],
                    ['action_type' => 'assign_to_me', 'value' => null],
                ],
            ],
        );

        HdSavedReply::query()->firstOrCreate(
            ['title' => 'Request Additional Details'],
            [
                'message' => "Hi {{customer.name}},\n\nCould you share any screenshots, error logs, or steps to reproduce for {{ticket.number}} so we can diagnose this faster?\n\nThanks,\n{{agent.name}}",
                'scope' => HdSavedReplyScope::Global,
                'actions' => [
                    ['action_type' => 'set_status', 'value' => 'waiting_customer'],
                ],
            ],
        );

        HdTicketView::query()->firstOrCreate(
            ['slug' => 'all-open'],
            [
                'label' => 'Open Queue',
                'icon' => 'inbox',
                'is_default' => true,
                'is_pinned' => true,
                'is_public' => true,
                'filters' => ['open_only' => true],
                'order_by' => 'id:desc',
            ],
        );

        HdTicketView::query()->firstOrCreate(
            ['slug' => 'sla-breached'],
            [
                'label' => 'SLA Breached',
                'icon' => 'alert',
                'is_pinned' => true,
                'is_public' => true,
                'filters' => ['agreement_status' => 'failed'],
                'order_by' => 'resolution_by:asc',
            ],
        );

        $generalCat = HdKbCategory::query()->firstOrCreate(
            ['slug' => 'general'],
            [
                'name' => 'General',
                'description' => 'Core guides, onboarding, and frequently asked questions.',
                'icon' => 'book-open',
                'visibility' => HdArticleVisibility::Public,
                'is_pinned' => true,
                'sort_order' => 1,
                'is_system' => true,
            ],
        );

        $billingCat = HdKbCategory::query()->firstOrCreate(
            ['slug' => 'account-billing'],
            [
                'name' => 'Account & Billing',
                'description' => 'Managing licenses, subscriptions, invoices, and team access.',
                'icon' => 'credit-card',
                'visibility' => HdArticleVisibility::Public,
                'is_pinned' => true,
                'sort_order' => 2,
            ],
        );

        HdKbArticle::query()->firstOrCreate(
            ['slug' => 'getting-started-with-support'],
            [
                'category_id' => $generalCat->id,
                'author_id' => $admin?->id,
                'title' => 'Getting Started with Agape Support',
                'excerpt' => 'Learn how to submit a support ticket, track SLA response times, and collaborate with our engineers.',
                'content' => '<h2>Submitting a Support Ticket</h2><p>Navigate to your Client Dashboard and open the <strong>Support</strong> tab. Choose a ticket template, describe your issue, and attach any relevant context.</p><h2>Tracking Progress & SLAs</h2><p>Every ticket is automatically assigned a Service Level Agreement target based on priority. You can reply directly in the thread or close and rate the ticket once resolved.</p>',
                'status' => HdArticleStatus::Published,
                'visibility' => HdArticleVisibility::Public,
                'is_pinned' => true,
                'pinned_order' => 1,
                'published_at' => now(),
            ],
        );

        HdKbArticle::query()->firstOrCreate(
            ['slug' => 'managing-software-licenses-and-domains'],
            [
                'category_id' => $billingCat->id,
                'author_id' => $admin?->id,
                'title' => 'Managing Software Licenses and Bound Domains',
                'excerpt' => 'How to activate, unbind, or renew your software licenses from the client portal.',
                'content' => '<h2>Domain Binding</h2><p>Your active licenses can be managed from the <strong>Licenses</strong> tab in the Client Dashboard. If you migrate servers, contact support or unbind the old domain before activating the new host.</p>',
                'status' => HdArticleStatus::Published,
                'visibility' => HdArticleVisibility::Public,
                'is_pinned' => false,
                'published_at' => now(),
            ],
        );
    }
}
