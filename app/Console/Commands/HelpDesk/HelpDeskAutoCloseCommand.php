<?php

namespace App\Console\Commands\HelpDesk;

use App\Services\HelpDesk\HdTicketService;
use Illuminate\Console\Command;

class HelpDeskAutoCloseCommand extends Command
{
    protected $signature = 'helpdesk:auto-close';

    protected $description = 'Auto-close resolved or waiting HelpDesk tickets after configured inactivity days.';

    public function handle(HdTicketService $tickets): int
    {
        $closed = $tickets->autoCloseStaleTickets();
        $this->info("Auto-closed {$closed} stale ticket(s).");

        return self::SUCCESS;
    }
}
