<?php

namespace App\Console\Commands;

use App\Services\ReferenceDataDeduplicator;
use Illuminate\Console\Command;

class DedupeReferenceData extends Command
{
    protected $signature = 'data:dedupe-reference {--dry-run : Show what would change and exit}';

    protected $description = 'Collapse duplicate rows in the school reference tables (sessions, sections, houses, …)';

    public function handle(ReferenceDataDeduplicator $deduper): int
    {
        $plan = $deduper->plan();

        if (empty($plan)) {
            $this->info('No duplicate reference data. Nothing to do.');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->line('<comment>Duplicate reference rows found:</comment>');
        $this->table(
            ['Table', 'Groups', 'Rows to remove', 'Examples'],
            collect($plan)->map(fn ($r, $table) => [
                $table, $r['groups'], $r['duplicates'], implode("\n", $r['examples']),
            ])->values()->all()
        );

        $total = collect($plan)->sum('duplicates');

        if ($this->option('dry-run')) {
            $this->info("Dry run: {$total} row(s) would be removed. Nothing was changed.");

            return self::SUCCESS;
        }

        $this->newLine();
        $this->warn("This will delete {$total} row(s). References to them are repointed at the row that is kept.");
        $this->warn('Back up database/database.sqlite first — it is a single file, so a copy is enough.');

        if (!$this->confirm('Go ahead?', false)) {
            $this->info('Nothing was changed.');

            return self::SUCCESS;
        }

        $summary = $deduper->run();

        $blocked = [];
        foreach ($summary as $table => $r) {
            $this->line(sprintf('  %-22s removed %d, repointed %d reference(s)', $table, $r['deleted'], $r['repointed']));
            $blocked = array_merge($blocked, $r['blocked']);
        }

        if ($blocked) {
            $this->newLine();
            $this->warn('Left alone because something still points at them:');
            foreach ($blocked as $line) {
                $this->line('  - ' . $line);
            }
        }

        $this->newLine();
        $this->info('Done. Run `php artisan migrate` to add the unique indexes that stop this recurring.');

        return self::SUCCESS;
    }
}
