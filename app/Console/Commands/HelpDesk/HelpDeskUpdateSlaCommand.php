<?php

namespace App\Console\Commands\HelpDesk;

use App\Services\HelpDesk\HdSlaService;
use Illuminate\Console\Command;

class HelpDeskUpdateSlaCommand extends Command
{
    protected $signature = 'helpdesk:update-sla';

    protected $description = 'Refresh SLA agreement statuses for open HelpDesk tickets.';

    public function handle(HdSlaService $sla): int
    {
        $updated = $sla->refreshAgreementStatuses();
        $this->info("Updated SLA status on {$updated} ticket(s).");

        return self::SUCCESS;
    }
}
