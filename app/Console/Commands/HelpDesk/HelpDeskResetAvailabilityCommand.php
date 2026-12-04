<?php

namespace App\Console\Commands\HelpDesk;

use App\Services\HelpDesk\HdAssignmentService;
use Illuminate\Console\Command;

class HelpDeskResetAvailabilityCommand extends Command
{
    protected $signature = 'helpdesk:reset-availability';

    protected $description = 'Reset expired agent availability statuses back to Active.';

    public function handle(HdAssignmentService $assignment): int
    {
        $reset = $assignment->resetExpiredAvailability();
        $this->info("Reset {$reset} expired agent availability record(s).");

        return self::SUCCESS;
    }
}
