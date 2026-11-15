<?php

namespace App\Console\Commands;

use App\Services\Fees\FeeReconciler;
use Illuminate\Console\Command;

class ReconcileFees extends Command
{
    protected $signature = 'fees:reconcile {--limit=10 : Examples to print per check}';

    protected $description = 'Check that fee items, receipts and cashier shifts agree with each other (read-only)';

    public function handle(FeeReconciler $reconciler): int
    {
        $issues = $reconciler->run();

        foreach (FeeReconciler::CHECKS as $key => $label) {
            $found = $issues[$key];
            $this->line(sprintf('%s %s%s', $found ? '<fg=red>FAIL</>' : '<fg=green>ok  </>', $label, $found ? ' (' . count($found) . ')' : ''));
            foreach (array_slice($found, 0, (int) $this->option('limit')) as $row) {
                $this->line("       {$row['ref']}: {$row['detail']}");
            }
        }

        $total = $reconciler->total($issues);
        $this->newLine();
        $total ? $this->error("{$total} problem(s) found. Nothing was changed.") : $this->info('All records agree.');

        return $total ? self::FAILURE : self::SUCCESS;
    }
}
