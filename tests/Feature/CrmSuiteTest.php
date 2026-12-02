<?php

namespace Tests\Feature;

use App\Enums\Crm\CrmDealStage;
use App\Enums\Crm\CrmDealStatus;
use App\Enums\Crm\CrmInvoiceStatus;
use App\Enums\Crm\CrmLeadStatus;
use App\Enums\Crm\CrmQuotationStatus;
use App\Enums\Crm\CrmTaskStatus;
use App\Models\Crm\CrmAutomationRule;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmInvoice;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmProject;
use App\Models\Crm\CrmQuotation;
use App\Models\Crm\CrmTicket;
use App\Models\User;
use Database\Seeders\CrmSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmSuiteTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_guest_and_non_admin_cannot_access_crm_admin(): void
    {
        $this->get(route('admin.crm.dashboard'))->assertRedirect(route('admin.login'));

        $client = User::factory()->create();
        $this->actingAs($client)->get(route('admin.crm.dashboard'))->assertForbidden();
    }

    public function test_admin_can_view_crm_dashboard_and_reports(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.crm.dashboard'))->assertOk()->assertSee('CRM Overview');
        $this->actingAs($admin)->get(route('admin.crm.reports.index'))->assertOk()->assertSee('CRM Reports');
        $this->actingAs($admin)->get(route('admin.crm.calendar.index'))->assertOk();
    }

    public function test_lead_can_be_created_and_converted_into_company_contact_and_deal(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.crm.leads.store'), [
            'first_name' => 'Aarav',
            'last_name' => 'Mehta',
            'company_name' => 'Mehta Logistics',
            'email' => 'aarav@mehtalogistics.in',
            'phone' => '9876543210',
            'source' => 'website',
            'interested_service' => 'ERP Development',
            'estimated_budget' => 250000,
            'status' => CrmLeadStatus::Qualified->value,
            'priority' => 'high',
            'score' => 80,
        ])->assertRedirect();

        $lead = CrmLead::query()->where('email', 'aarav@mehtalogistics.in')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.crm.leads.convert', $lead), [
            'company_name' => 'Mehta Logistics',
            'create_deal' => '1',
            'deal_title' => 'Mehta ERP Build',
            'deal_value' => 250000,
        ])->assertRedirect(route('admin.crm.leads.show', $lead));

        $lead->refresh();
        $this->assertSame(CrmLeadStatus::Converted, $lead->status);
        $this->assertNotNull($lead->converted_company_id);
        $this->assertNotNull($lead->converted_contact_id);
        $this->assertNotNull($lead->converted_deal_id);
    }

    public function test_contact_form_automatically_captures_crm_lead_without_duplicates(): void
    {
        $this->seed([PermissionSeeder::class, CrmSeeder::class]);

        $payload = [
            'name' => 'Priya Sharma',
            'email' => 'priya@example.com',
            'phone' => '9988776655',
            'company' => 'Sharma Tech',
            'subject' => 'Web App Inquiry',
            'message' => 'We need a custom Laravel portal.',
        ];

        $this->post(route('contact.store'), $payload)->assertRedirect(route('contact.create'));
        $this->assertSame(1, CrmLead::query()->where('email', 'priya@example.com')->count());

        $this->post(route('contact.store'), $payload)->assertRedirect(route('contact.create'));
        $this->assertSame(1, CrmLead::query()->where('email', 'priya@example.com')->count());
    }

    public function test_deal_pipeline_stage_update_to_won_triggers_project_creation(): void
    {
        $this->seed([PermissionSeeder::class, CrmSeeder::class]);
        $admin = $this->admin();

        $company = CrmCompany::query()->create(['name' => 'Acme Corp', 'company_type' => 'client', 'status' => 'active']);
        $deal = CrmDeal::query()->create([
            'title' => 'Acme Cloud Migration',
            'company_id' => $company->id,
            'stage' => CrmDealStage::Negotiation,
            'status' => CrmDealStatus::Open,
            'value' => 120000,
            'currency' => 'INR',
            'probability' => 80,
            'owner_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('admin.crm.deals.stage', $deal), ['stage' => CrmDealStage::Won->value])
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => 'won']);

        $deal->refresh();
        $this->assertSame(CrmDealStatus::Won, $deal->status);
        $this->assertDatabaseHas('crm_projects', ['deal_id' => $deal->id, 'name' => 'Acme Cloud Migration']);
        $this->assertNotNull(CrmAutomationRule::query()->where('trigger_event', 'deal.won')->first()?->last_triggered_at);
    }

    public function test_quotation_can_be_created_converted_to_invoice_and_paid(): void
    {
        $admin = $this->admin();
        $company = CrmCompany::query()->create(['name' => 'Beta Systems', 'company_type' => 'client', 'status' => 'active']);

        $this->actingAs($admin)->post(route('admin.crm.quotations.store'), [
            'company_id' => $company->id,
            'quotation_date' => now()->toDateString(),
            'currency' => 'INR',
            'discount_amount' => 0,
            'status' => CrmQuotationStatus::Sent->value,
            'items' => [
                ['description' => 'Custom CRM Setup', 'quantity' => 1, 'unit_price' => 50000, 'tax_rate' => 18],
            ],
        ])->assertRedirect();

        $quotation = CrmQuotation::query()->firstOrFail();
        $this->assertEquals(59000.00, (float) $quotation->total);

        $this->actingAs($admin)
            ->post(route('admin.crm.quotations.convert-to-invoice', $quotation))
            ->assertRedirect();

        $invoice = CrmInvoice::query()->where('quotation_id', $quotation->id)->firstOrFail();
        $this->assertEquals(59000.00, (float) $invoice->total);
        $this->assertSame(CrmQuotationStatus::Accepted, $quotation->fresh()->status);

        $this->actingAs($admin)->post(route('admin.crm.invoices.payments.store', $invoice), [
            'amount' => 20000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
        ])->assertRedirect();

        $this->assertSame(CrmInvoiceStatus::PartiallyPaid, $invoice->fresh()->status);

        $this->actingAs($admin)->post(route('admin.crm.invoices.payments.store', $invoice), [
            'amount' => 39000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'upi',
        ])->assertRedirect();

        $this->assertSame(CrmInvoiceStatus::Paid, $invoice->fresh()->status);
    }

    public function test_project_tasks_recalculate_progress(): void
    {
        $admin = $this->admin();
        $project = CrmProject::query()->create(['name' => 'Portal Build', 'budget' => 10000, 'currency' => 'INR']);

        $this->actingAs($admin)->post(route('admin.crm.projects.tasks.store', $project), [
            'title' => 'Setup DB',
            'priority' => 'high',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.crm.projects.tasks.store', $project), [
            'title' => 'Build UI',
            'priority' => 'medium',
        ])->assertRedirect();

        $task = $project->tasks()->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.crm.projects.tasks.status', [$project, $task]), [
            'status' => CrmTaskStatus::Done->value,
        ])->assertRedirect();

        $this->assertSame(50, $project->fresh()->progress);
    }

    public function test_client_portal_scopes_quotations_invoices_and_tickets_to_client(): void
    {
        $clientUser = User::factory()->create(['email' => 'client@acme.com']);
        $otherUser = User::factory()->create(['email' => 'other@beta.com']);

        $acme = CrmCompany::query()->create(['name' => 'Acme', 'company_type' => 'client', 'status' => 'active']);
        $beta = CrmCompany::query()->create(['name' => 'Beta', 'company_type' => 'client', 'status' => 'active']);

        $acmeContact = CrmContact::query()->create([
            'company_id' => $acme->id,
            'user_id' => $clientUser->id,
            'first_name' => 'Acme',
            'email' => 'client@acme.com',
        ]);

        $acmeQuote = CrmQuotation::query()->create([
            'company_id' => $acme->id,
            'contact_id' => $acmeContact->id,
            'quotation_date' => now()->toDateString(),
            'status' => CrmQuotationStatus::Sent,
            'total' => 10000,
        ]);

        $betaQuote = CrmQuotation::query()->create([
            'company_id' => $beta->id,
            'quotation_date' => now()->toDateString(),
            'status' => CrmQuotationStatus::Sent,
            'total' => 20000,
        ]);

        $this->actingAs($clientUser)
            ->get(route('dashboard.crm.quotations.show', $acmeQuote))
            ->assertOk()
            ->assertSee($acmeQuote->quotation_number);

        $this->actingAs($clientUser)
            ->get(route('dashboard.crm.quotations.show', $betaQuote))
            ->assertForbidden();

        $this->actingAs($clientUser)
            ->post(route('dashboard.crm.tickets.store'), [
                'subject' => 'Login issue on portal',
                'category' => 'application_issues',
                'priority' => 'high',
                'description' => 'Cannot access billing tab.',
            ])
            ->assertRedirect();

        $ticket = CrmTicket::query()->where('subject', 'Login issue on portal')->firstOrFail();

        $this->actingAs($otherUser)
            ->get(route('dashboard.crm.tickets.show', $ticket))
            ->assertForbidden();
    }
}
