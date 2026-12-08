<?php

namespace App\Console\Commands;

use App\Services\Billing\InvoiceGeneratorService;
use Illuminate\Console\Command;

class GenerateMonthlyInvoicesCommand extends Command
{
    protected $signature = 'invoices:generate {--month= : Billing month in YYYY-MM format}';

    protected $description = 'Generate monthly maintenance invoices for all flats';

    public function handle(InvoiceGeneratorService $generator): int
    {
        $month = $this->option('month') ?: now()->format('Y-m');
        $count = $generator->generateForMonth($month);

        $this->info("Generated {$count} invoice(s) for {$month}.");

        return self::SUCCESS;
    }
}
