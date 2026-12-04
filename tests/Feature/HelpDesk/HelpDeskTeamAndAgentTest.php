<?php

namespace Tests\Feature\HelpDesk;

use App\Enums\Crm\CrmPriority;
use App\Enums\Crm\CrmTicketStatus;
use App\Enums\HelpDesk\HdAgentAvailability;
use App\Models\HelpDesk\HdAgent;
use App\Models\HelpDesk\HdTeam;
use App\Models\User;
use App\Services\HelpDesk\HdTicketService;
use Database\Seeders\HelpDeskSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpDeskTeamAndAgentTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_assignment_respects_agent_availability_tiers_and_expiry_reset(): void
    {
        $this->seed([PermissionSeeder::class, HelpDeskSeeder::class]);

        $activeAgent = User::factory()->admin()->create(['name' => 'Active Agent']);
        $awayAgent = User::factory()->admin()->create(['name' => 'Away Agent']);
        $unavailableAgent = User::factory()->admin()->create(['name' => 'Unavailable Agent']);

        HdAgent::query()->create([
            'user_id' => $activeAgent->id,
            'availability' => HdAgentAvailability::Active,
        ]);
        HdAgent::query()->create([
            'user_id' => $awayAgent->id,
            'availability' => HdAgentAvailability::Away,
            'availability_expires_at' => now()->subMinute(),
        ]);
        HdAgent::query()->create([
            'user_id' => $unavailableAgent->id,
            'availability' => HdAgentAvailability::Unavailable,
        ]);

        $team = HdTeam::query()->create([
            'name' => 'Tiered Support',
            'slug' => 'tiered-support',
            'assignment_strategy' => 'round_robin',
        ]);
        $team->members()->sync([$unavailableAgent->id, $awayAgent->id, $activeAgent->id]);

        /** @var HdTicketService $ticketService */
        $ticketService = app(HdTicketService::class);

        $ticket = $ticketService->createTicket([
            'subject' => 'Needs active agent',
            'description' => 'Test availability tiering',
            'category' => 'general_inquiry',
            'priority' => CrmPriority::Medium,
            'status' => CrmTicketStatus::New,
            'team_id' => $team->id,
        ]);

        // Must pick Active Agent even though Unavailable/Away were listed first
        $this->assertSame($activeAgent->id, $ticket->assigned_to);

        // Reset expired availability
        $this->artisan('helpdesk:reset-availability')->assertSuccessful();
        $this->assertSame(
            HdAgentAvailability::Active,
            HdAgent::query()->where('user_id', $awayAgent->id)->firstOrFail()->availability
        );
    }
}
