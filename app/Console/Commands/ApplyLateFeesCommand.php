<?php

namespace App\Console\Commands;

use App\Services\Billing\InvoiceGeneratorService;
use Illuminate\Console\Command;

class ApplyLateFeesCommand extends Command
{
    protected $signature = 'invoices:apply-late-fees';

    protected $description = 'Apply fixed flat late fee once to overdue invoices past grace period';

    public function handle(InvoiceGeneratorService $generator): int
    {
        $count = $generator->applyLateFees();

        $this->info("Applied late fee to {$count} overdue invoice(s).");

        return self::SUCCESS;
    }
}
