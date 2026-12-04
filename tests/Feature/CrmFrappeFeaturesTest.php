<?php

namespace Tests\Feature;

use App\Enums\Crm\CrmLeadStatus;
use App\Models\Crm\CrmAssignmentRule;
use App\Models\Crm\CrmBooking;
use App\Models\Crm\CrmBookingPage;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmNote;
use App\Models\Crm\CrmSlaPolicy;
use App\Models\User;
use Database\Seeders\CrmSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CrmFrappeFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_command_palette_searches_crm_records(): void
    {
        $admin = $this->admin();
        CrmLead::query()->create([
            'first_name' => 'Rohan',
            'last_name' => 'Kulkarni',
            'company_name' => 'Kulkarni Cloud',
            'email' => 'rohan@kulkarni.io',
            'source' => 'website',
            'status' => CrmLeadStatus::New,
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.crm.search', ['q' => 'Kulkarni']))
            ->assertOk()
            ->assertJsonFragment(['title' => 'Rohan Kulkarni', 'type' => 'Lead']);
    }

    public function test_public_booking_page_creates_booking_activity_and_lead_and_prevents_double_booking(): void
    {
        $this->seed([PermissionSeeder::class, CrmSeeder::class]);
        $host = $this->admin();

        $page = CrmBookingPage::query()->create([
            'slug' => 'discovery-call',
            'title' => '30-Min Discovery Call',
            'host_id' => $host->id,
            'duration_minutes' => 30,
            'buffer_minutes' => 15,
            'working_hours' => [
                'monday' => ['enabled' => true, 'start' => '09:00', 'end' => '17:00'],
                'tuesday' => ['enabled' => true, 'start' => '09:00', 'end' => '17:00'],
                'wednesday' => ['enabled' => true, 'start' => '09:00', 'end' => '17:00'],
                'thursday' => ['enabled' => true, 'start' => '09:00', 'end' => '17:00'],
                'friday' => ['enabled' => true, 'start' => '09:00', 'end' => '17:00'],
                'saturday' => ['enabled' => true, 'start' => '09:00', 'end' => '17:00'],
                'sunday' => ['enabled' => true, 'start' => '09:00', 'end' => '17:00'],
            ],
            'is_active' => true,
        ]);

        $tomorrow = now()->addDay()->format('Y-m-d');
        $this->get(route('booking.show', ['bookingPage' => $page->slug, 'date' => $tomorrow]))
            ->assertOk()
            ->assertSee('30-Min Discovery Call');

        $slotStart = now()->addDay()->setTime(10, 0)->toIso8601String();

        $this->post(route('booking.reserve', $page->slug), [
            'guest_name' => 'Ananya Verma',
            'guest_email' => 'ananya@verma.dev',
            'guest_phone' => '9876501234',
            'starts_at' => $slotStart,
            'notes' => 'Need SaaS architecture review',
        ])->assertRedirect(route('booking.show', $page->slug));

        $booking = CrmBooking::query()->where('guest_email', 'ananya@verma.dev')->firstOrFail();
        $this->assertNotNull($booking->lead_id);
        $this->assertNotNull($booking->activity_id);

        // Attempting to book the exact same slot must fail cleanly
        $this->post(route('booking.reserve', $page->slug), [
            'guest_name' => 'Another Guest',
            'guest_email' => 'other@verma.dev',
            'starts_at' => $slotStart,
        ])->assertSessionHas('error');
    }

    public function test_sla_policy_and_status_change_logs_are_recorded(): void
    {
        CrmSlaPolicy::query()->create([
            'name' => 'High Lead SLA',
            'target_type' => 'lead',
            'priority' => 'high',
            'first_response_minutes' => 60,
            'resolution_minutes' => 1440,
            'is_active' => true,
        ]);

        $lead = CrmLead::query()->create([
            'first_name' => 'Vikram',
            'source' => 'website',
            'priority' => 'high',
            'status' => CrmLeadStatus::New,
        ]);

        $this->assertNotNull($lead->first_response_due_at);
        $this->assertNull($lead->first_responded_at);
        $this->assertSame(1, $lead->statusLogs()->count());

        $lead->update(['status' => CrmLeadStatus::Contacted]);

        $lead->refresh();
        $this->assertNotNull($lead->first_responded_at);
        $this->assertSame('met', $lead->slaHealth());
        $this->assertSame(2, $lead->statusLogs()->count());
        $this->assertSame('new', $lead->statusLogs()->first()->from_status);
        $this->assertSame('contacted', $lead->statusLogs()->first()->to_status);
    }

    public function test_pinned_notes_can_be_created_and_toggled(): void
    {
        $admin = $this->admin();
        $lead = CrmLead::query()->create(['first_name' => 'Neha', 'source' => 'manual', 'status' => CrmLeadStatus::New]);

        $this->actingAs($admin)->post(route('admin.crm.notes.store'), [
            'subject_kind' => 'lead',
            'subject_id' => $lead->id,
            'title' => 'Budget confirmed',
            'content' => 'Client approved 5L INR budget.',
            'is_pinned' => '1',
        ])->assertRedirect();

        $note = CrmNote::query()->firstOrFail();
        $this->assertTrue($note->is_pinned);

        $this->actingAs($admin)->post(route('admin.crm.notes.pin', $note))->assertRedirect();
        $this->assertFalse($note->fresh()->is_pinned);
    }

    public function test_bulk_actions_and_csv_import_work_for_leads(): void
    {
        $admin = $this->admin();
        $assignee = User::factory()->create();

        $csv = "first_name,last_name,email,company_name,source\n"
            ."Kiran,Rao,kiran@rao.com,Rao Tech,referral\n"
            ."Sita,Patel,sita@patel.com,Patel Co,website\n"
            ."Kiran,Dup,kiran@rao.com,Rao Tech,referral\n";

        $file = UploadedFile::fake()->createWithContent('leads.csv', $csv);

        $this->actingAs($admin)->post(route('admin.crm.import.store'), [
            'target_type' => 'leads',
            'file' => $file,
        ])->assertSessionHas('status', 'Import complete: 2 imported, 1 skipped.');

        $leadIds = CrmLead::query()->pluck('id')->all();
        $this->assertCount(2, $leadIds);

        $this->actingAs($admin)->post(route('admin.crm.leads.bulk'), [
            'ids' => $leadIds,
            'action' => 'assign',
            'assigned_to' => $assignee->id,
        ])->assertRedirect();

        $this->assertSame(2, CrmLead::query()->where('assigned_to', $assignee->id)->count());
    }

    public function test_round_robin_assignment_rule_distributes_leads(): void
    {
        $this->seed([PermissionSeeder::class, CrmSeeder::class]);
        $admin = $this->admin();
        $rep1 = User::factory()->create();
        $rep2 = User::factory()->create();

        CrmAssignmentRule::query()->create([
            'name' => 'Sales Rotation',
            'target_type' => 'lead',
            'strategy' => 'round_robin',
            'user_ids' => [$rep1->id, $rep2->id],
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post(route('admin.crm.leads.store'), [
            'first_name' => 'LeadOne',
            'source' => 'website',
            'status' => 'new',
            'priority' => 'medium',
        ]);

        $this->actingAs($admin)->post(route('admin.crm.leads.store'), [
            'first_name' => 'LeadTwo',
            'source' => 'website',
            'status' => 'new',
            'priority' => 'medium',
        ]);

        $this->assertSame($rep1->id, CrmLead::query()->where('first_name', 'LeadOne')->value('assigned_to'));
        $this->assertSame($rep2->id, CrmLead::query()->where('first_name', 'LeadTwo')->value('assigned_to'));
    }

    public function test_website_enrichment_updates_lead_notes_and_blocks_private_hosts(): void
    {
        $admin = $this->admin();

        Http::fake([
            'https://agapeinfosys.com' => Http::response(
                '<html><head><title>Agape Infosys — IT Consultancy</title><meta name="description" content="Enterprise software & cloud engineering."></head></html>',
                200
            ),
        ]);

        $lead = CrmLead::query()->create([
            'first_name' => 'Test',
            'website' => 'https://agapeinfosys.com',
            'source' => 'manual',
            'status' => CrmLeadStatus::New,
        ]);

        $this->actingAs($admin)->post(route('admin.crm.enrich'), [
            'subject_kind' => 'lead',
            'subject_id' => $lead->id,
        ])->assertSessionHas('status', 'Record enriched from website.');

        $this->assertStringContainsString('Agape Infosys', (string) $lead->fresh()->notes);

        $localLead = CrmLead::query()->create([
            'first_name' => 'Local',
            'website' => 'http://127.0.0.1/admin',
            'source' => 'manual',
            'status' => CrmLeadStatus::New,
        ]);

        $this->actingAs($admin)->post(route('admin.crm.enrich'), [
            'subject_kind' => 'lead',
            'subject_id' => $localLead->id,
        ])->assertSessionHas('error');
    }
}
