<?php

namespace App\Console\Commands;

use App\Services\DemoDataPurger;
use Illuminate\Console\Command;

class PurgeDemoData extends Command
{
    protected $signature = 'data:purge-demo
        {--dry-run : List what would be emptied and exit}
        {--show-kept : Also list the tables that are kept, with their row counts}
        {--force : Skip the confirmation, and allow running outside the local environment}
        {--include-recent : Allow emptying tables that hold rows created in the last 30 days}';

    protected $description = 'Empty the demo records (students, receipts, attendance, …), keeping the school setup';

    public function handle(DemoDataPurger $purger): int
    {
        $plan = $purger->plan();
        $detach = $purger->detachCount();
        $resetPlan = $purger->resetPlan();

        if (empty($plan) && $detach === 0 && empty($resetPlan)) {
            $this->info('No demo records found — every table outside the keep list is already empty.');

            return self::SUCCESS;
        }

        $rows = array_sum($plan);

        $this->newLine();
        $this->line('<comment>Tables that would be emptied:</comment>');
        $this->table(
            ['Table', 'Rows'],
            collect($plan)->map(fn ($n, $table) => [$table, number_format($n)])->values()->all()
        );
        $this->line(sprintf('  <comment>%d table(s), %s row(s).</comment>', count($plan), number_format($rows)));

        if ($detach > 0) {
            $this->newLine();
            $this->line(sprintf(
                '<comment>%d demo staff assignment(s) on kept rows will be cleared</comment> (class_subjects.teacher_id, classes.coordinator_id, sections.in_charge_teacher_id).',
                $detach
            ));
            $this->line('  The mappings themselves are kept — a class keeps its subject whoever teaches it.');
        }

        if ($resetPlan) {
            $this->newLine();
            $this->line('<comment>Leftover demo state on kept rows will be cleared:</comment>');
            foreach ($resetPlan as $column => $n) {
                $this->line(sprintf('  %-38s %d row(s)', $column, $n));
            }
            if (isset($resetPlan['academic_sessions.fees_locked_at'])) {
                $this->line('  Clearing the year-end fee lock: a demo lock left on a kept session blocks');
                $this->line('  fee collection, imports and price changes for the school that inherits it.');
            }
        }

        if ($this->option('show-kept')) {
            $this->newLine();
            $this->line('<info>Tables that are kept:</info>');
            $this->table(
                ['Table', 'Rows'],
                collect($purger->keepCounts())->map(fn ($n, $table) => [$table, number_format($n)])->values()->all()
            );
        }

        // This command was written to clear a database that held nothing but demo data.
        // Once someone has started using the system it is no longer safe to assume that:
        // recent rows are far more likely to be their work than leftover seed data.
        $recent = $this->recentlyTouched(array_keys($plan));

        if ($recent) {
            $this->newLine();
            $this->warn('Some of these tables hold rows created in the last 30 days:');
            foreach ($recent as $table => $info) {
                $this->line(sprintf('  %-28s %d row(s), newest %s', $table, $info['count'], $info['newest']));
            }
            $this->line('  That is more likely to be real work than leftover demo data — check before continuing.');
        }

        if ($this->option('dry-run')) {
            $this->newLine();
            $this->info('Dry run. Nothing was changed.');

            return self::SUCCESS;
        }

        if ($recent && !$this->option('include-recent')) {
            $this->newLine();
            $this->error('Refusing to run: the tables above contain recent rows. Review them, then pass');
            $this->error('--include-recent if you really do want them deleted.');

            return self::FAILURE;
        }

        if (!app()->environment('local') && !$this->option('force')) {
            $this->error('Refusing to run outside the local environment. Pass --force if you are certain.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->warn(sprintf('This permanently deletes %s row(s) from %d table(s), including every student,', number_format($rows), count($plan)));
        $this->warn('guardian, staff member, fee receipt and ledger entry. It cannot be undone.');
        $this->warn('Back up database/database.sqlite first — it is one file, so a copy is enough.');
        $this->newLine();

        if (!$this->option('force') && !$this->confirm('Go ahead?', false)) {
            $this->info('Nothing was changed.');

            return self::SUCCESS;
        }

        $result = $purger->run();

        $this->newLine();
        $this->info(sprintf(
            'Emptied %d table(s), %s row(s); cleared %d staff assignment(s). Id counters reset.',
            $result['tables'],
            number_format($result['rows']),
            $result['detached']
        ));
        if (!empty($result['cleared'])) {
            $this->info(sprintf('Cleared %d leftover demo state value(s) on kept rows.', $result['cleared']));
        }
        if (!empty($result['deleted_users'])) {
            $this->info(sprintf('Purged %d demo/test user login(s) (student/parent test accounts).', $result['deleted_users']));
        }
        if (!empty($result['files_deleted'])) {
            $this->info(sprintf('Cleaned %d orphaned demo upload file(s) from public/uploads.', $result['files_deleted']));
        }

        return self::SUCCESS;
    }

    /**
     * Tables that hold rows created in the last 30 days, with the newest timestamp.
     *
     * @param  list<string>  $tables
     * @return array<string, array{count: int, newest: string}>
     */
    private function recentlyTouched(array $tables): array
    {
        $cutoff = now()->subDays(30);
        $found = [];

        foreach ($tables as $table) {
            if (!\Illuminate\Support\Facades\Schema::hasColumn($table, 'created_at')) {
                continue;
            }

            $rows = \Illuminate\Support\Facades\DB::table($table)->where('created_at', '>=', $cutoff);
            $count = (clone $rows)->count();

            if ($count > 0) {
                $found[$table] = [
                    'count' => $count,
                    'newest' => (string) (clone $rows)->max('created_at'),
                ];
            }
        }

        return $found;
    }
}
