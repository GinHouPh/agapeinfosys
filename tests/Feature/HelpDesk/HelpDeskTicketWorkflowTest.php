<?php

namespace Tests\Feature\HelpDesk;

use App\Enums\Crm\CrmPriority;
use App\Enums\Crm\CrmTicketStatus;
use App\Enums\HelpDesk\HdAgreementStatus;
use App\Enums\HelpDesk\HdSavedReplyScope;
use App\Models\Crm\CrmTicket;
use App\Models\HelpDesk\HdSavedReply;
use App\Models\HelpDesk\HdSetting;
use App\Models\HelpDesk\HdTicketTemplate;
use App\Models\User;
use Database\Seeders\HelpDeskSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpDeskTicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_can_view_helpdesk_dashboard_and_ticket_queue(): void
    {
        $this->seed([PermissionSeeder::class, HelpDeskSeeder::class]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.helpdesk.dashboard'))
            ->assertOk()
            ->assertSee('HelpDesk Analytics');

        $this->actingAs($admin)
            ->get(route('admin.helpdesk.tickets.index'))
            ->assertOk()
            ->assertSee('HelpDesk Ticket Queue');
    }

    public function test_ticket_creation_reply_sla_pause_merge_split_and_reactions(): void
    {
        $this->seed([PermissionSeeder::class, HelpDeskSeeder::class]);
        $admin = $this->admin();
        $template = HdTicketTemplate::query()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.helpdesk.tickets.store'), [
                'subject' => 'API 500 error on checkout',
                'description' => 'Steps to reproduce...',
                'category' => 'application_issues',
                'priority' => CrmPriority::High->value,
                'status' => CrmTicketStatus::New->value,
                'template_id' => $template->id,
                'tags' => 'api, checkout',
            ])
            ->assertRedirect();

        $ticket = CrmTicket::query()->where('subject', 'API 500 error on checkout')->firstOrFail();
        $this->assertNotNull($ticket->sla_id);
        $this->assertNotNull($ticket->response_by);
        $this->assertNotNull($ticket->resolution_by);
        $this->assertNotNull($ticket->feedback_token);
        $this->assertSame(HdAgreementStatus::FirstResponseDue, $ticket->agreement_status);
        $this->assertSame(['api', 'checkout'], $ticket->tags);

        // Saved reply with actions
        $savedReply = HdSavedReply::query()->create([
            'title' => 'Investigating Now',
            'message' => 'Hello {{customer.name}}, working on {{ticket.number}}.',
            'scope' => HdSavedReplyScope::Global,
            'actions' => [['action_type' => 'assign_to_me', 'value' => null]],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.helpdesk.tickets.reply', $ticket), [
                'body' => 'Hello Customer, working on it.',
                'saved_reply_id' => $savedReply->id,
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertNotNull($ticket->first_responded_at);
        $this->assertSame(HdAgreementStatus::ResolutionDue, $ticket->agreement_status);
        $this->assertSame($admin->id, $ticket->assigned_to);
        $this->assertSame(CrmTicketStatus::InProgress, $ticket->status);

        $reply = $ticket->replies()->firstOrFail();

        // Pin & React
        $this->actingAs($admin)
            ->post(route('admin.helpdesk.tickets.replies.pin', [$ticket, $reply]))
            ->assertRedirect();
        $this->assertTrue($reply->fresh()->is_pinned);

        $this->actingAs($admin)
            ->post(route('admin.helpdesk.tickets.replies.react', [$ticket, $reply]), ['emoji' => '👍'])
            ->assertRedirect();
        $this->assertDatabaseHas('hd_reply_reactions', [
            'reply_id' => $reply->id,
            'user_id' => $admin->id,
            'emoji' => '👍',
        ]);

        // Pause SLA via WaitingCustomer
        $this->actingAs($admin)
            ->put(route('admin.helpdesk.tickets.update', $ticket), [
                'status' => CrmTicketStatus::WaitingCustomer->value,
                'priority' => CrmPriority::High->value,
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(HdAgreementStatus::Paused, $ticket->agreement_status);
        $this->assertNotNull($ticket->on_hold_since);

        // Split reply into new ticket
        $this->actingAs($admin)
            ->post(route('admin.helpdesk.tickets.split', [$ticket, $reply]), [
                'subject' => 'Follow-up Billing Question',
            ])
            ->assertRedirect();

        $splitTicket = CrmTicket::query()->where('subject', 'Follow-up Billing Question')->firstOrFail();
        $this->assertSame($ticket->id, $splitTicket->ticket_split_from_id);

        // Merge splitTicket into ticket
        $this->actingAs($admin)
            ->post(route('admin.helpdesk.tickets.merge', $splitTicket), [
                'target_ticket_id' => $ticket->id,
            ])
            ->assertRedirect();

        $splitTicket->refresh();
        $this->assertTrue($splitTicket->is_merged);
        $this->assertSame($ticket->id, $splitTicket->merged_with_id);
        $this->assertSame(CrmTicketStatus::Closed, $splitTicket->status);
    }

    public function test_mandatory_csat_on_customer_close_and_public_feedback(): void
    {
        $this->seed([PermissionSeeder::class, HelpDeskSeeder::class]);
        HdSetting::setValue('is_feedback_mandatory', true);

        $customer = User::factory()->create();
        $admin = $this->admin();

        $this->actingAs($customer)
            ->post(route('dashboard.crm.tickets.store'), [
                'subject' => 'Cannot download invoice PDF',
                'category' => 'general_inquiry',
                'priority' => 'medium',
                'description' => 'Getting 403 when downloading invoice.',
            ])
            ->assertRedirect();

        $ticket = CrmTicket::query()->where('subject', 'Cannot download invoice PDF')->firstOrFail();

        // Agent replies so first_responded_at is set
        $this->actingAs($admin)
            ->post(route('admin.helpdesk.tickets.reply', $ticket), [
                'body' => 'Fixed permissions on your invoice.',
            ]);

        // Closing without rating fails validation
        $this->actingAs($customer)
            ->post(route('dashboard.crm.tickets.close', $ticket), [])
            ->assertSessionHasErrors('rating');

        // Closing with rating succeeds
        $this->actingAs($customer)
            ->post(route('dashboard.crm.tickets.close', $ticket), [
                'rating' => 5,
                'comment' => 'Super fast!',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(CrmTicketStatus::Closed, $ticket->status);
        $this->assertSame(5, $ticket->feedback_rating);

        // Public tokenized feedback page works
        $this->get(route('help.feedback.show', $ticket->feedback_token))
            ->assertOk()
            ->assertSee($ticket->ticket_number);
    }

    public function test_auto_close_command_closes_stale_resolved_tickets(): void
    {
        $this->seed([PermissionSeeder::class, HelpDeskSeeder::class]);
        HdSetting::setValue('auto_close_tickets', true);
        HdSetting::setValue('auto_close_after_days', 5);

        $ticket = CrmTicket::query()->create([
            'subject' => 'Stale resolved ticket',
            'description' => 'Resolved a week ago.',
            'category' => 'general_inquiry',
            'priority' => CrmPriority::Medium,
            'status' => CrmTicketStatus::Resolved,
        ]);

        CrmTicket::query()->whereKey($ticket->id)->update(['updated_at' => now()->subDays(10)]);

        $this->artisan('helpdesk:auto-close')->assertSuccessful();

        $this->assertSame(CrmTicketStatus::Closed, $ticket->fresh()->status);
    }
}
