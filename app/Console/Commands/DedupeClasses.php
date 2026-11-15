<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Clean-up of duplicate classes and sections left by set-up scripts that were run repeatedly.
 * Dry run unless --apply is given; --apply backs up SQLite first and works in one transaction.
 *
 *  - Duplicate class (same school and name): the one with the most records stays. A copy is deleted
 *    only when NOTHING points at it or at its sections (students, subjects, timetable, fees, exams…).
 *  - Duplicate section in a class (same name once a leading "Section " is ignored, so "Section A" and
 *    "A"): the one with the most records stays. Students of a copy are moved to it, and the copy is
 *    deleted only when nothing else (subjects, lessons…) points at it.
 *  - Anything else that is in use is listed for a person to decide; it is never changed.
 */
class DedupeClasses extends Command
{
    protected $signature = 'classes:dedupe {--apply : Make the changes (default is a dry run)}';

    protected $description = 'Remove unused duplicate classes and sections (dry run unless --apply)';

    /** Students move between sections; every other reference blocks a delete. */
    private const MOVABLE = 'student_enrollments';

    public function handle(): int
    {
        $plan = $this->plan();

        $this->line('<fg=cyan>Duplicate classes to delete</> (' . count($plan['classes']) . ')');
        foreach (collect($plan['classes'])->groupBy('name') as $name => $rows) {
            $this->line(sprintf('  %s: delete %d (ids %s), keep #%d', $name, $rows->count(), $rows->pluck('id')->implode(', '), $rows->first()['keep']));
        }

        $this->line('<fg=cyan>Duplicate sections to delete</> (' . count($plan['sections']) . ')');
        foreach (collect($plan['sections'])->groupBy('class') as $class => $rows) {
            $this->line(sprintf('  %s: delete %s', $class, $rows->map(fn ($r) => "#{$r['id']} \"{$r['name']}\" (keep #{$r['keep']})")->implode(', ')));
        }

        $this->line('<fg=cyan>Students moved to the section that stays</> (' . array_sum(array_column($plan['moves'], 'students')) . ')');
        foreach ($plan['moves'] as $m) {
            $this->line("  {$m['students']} from section #{$m['from']} to #{$m['to']} ({$m['class']})");
        }

        if ($plan['blocked']) {
            $this->line('<fg=yellow>Needs a person (not touched)</>');
            foreach ($plan['blocked'] as $b) {
                $this->line("  {$b}");
            }
        }

        if (!$plan['classes'] && !$plan['sections']) {
            $this->info('Nothing to delete.');

            return self::SUCCESS;
        }

        if (!$this->option('apply')) {
            $this->newLine();
            $this->warn('Dry run: nothing was changed. Run again with --apply to make these changes.');

            return self::SUCCESS;
        }

        $this->backup();

        DB::transaction(function () use ($plan) {
            foreach ($plan['moves'] as $m) {
                DB::table(self::MOVABLE)->where('section_id', $m['from'])->update(['section_id' => $m['to'], 'updated_at' => now()]);
            }
            DB::table('sections')->whereIn('id', array_column($plan['sections'], 'id'))->delete();

            $classIds = array_column($plan['classes'], 'id');
            DB::table('sections')->whereIn('class_id', $classIds)->delete();
            DB::table('classes')->whereIn('id', $classIds)->delete();
        });

        $this->info(sprintf('Done: %d class(es) and %d section(s) deleted, %d student(s) moved.', count($plan['classes']), count($plan['sections']), array_sum(array_column($plan['moves'], 'students'))));

        return self::SUCCESS;
    }

    /** @return array{classes: list<array>, sections: list<array>, moves: list<array>, blocked: list<string>} */
    private function plan(): array
    {
        $classRefs = $this->tablesWith('class_id', ['classes', 'sections']);
        $sectionRefs = $this->tablesWith('section_id', ['sections']);

        $plan = ['classes' => [], 'sections' => [], 'moves' => [], 'blocked' => []];

        // Records pointing at each section / class, counted once.
        $sectionUse = $this->countBy($sectionRefs, 'section_id');
        $classUse = $this->countBy($classRefs, 'class_id');
        $sectionsByClass = DB::table('sections')->get()->groupBy('class_id');

        $deletedClassIds = [];
        $classes = DB::table('classes')->orderBy('id')->get();
        foreach ($classes->groupBy(fn ($c) => ($c->school_id ?? 0) . '|' . mb_strtolower(trim($c->name))) as $group) {
            if ($group->count() < 2) {
                continue;
            }
            $weight = fn ($c) => array_sum($classUse[$c->id] ?? []) + $sectionsByClass->get($c->id, collect())->sum(fn ($s) => array_sum($sectionUse[$s->id] ?? []));
            $keep = $group->sort(fn ($x, $y) => [-$weight($x), $x->id] <=> [-$weight($y), $y->id])->first();

            foreach ($group->where('id', '!=', $keep->id) as $dup) {
                $usedBy = $this->describe($classUse[$dup->id] ?? []);
                foreach ($sectionsByClass->get($dup->id, collect()) as $s) {
                    $usedBy .= $this->describe($sectionUse[$s->id] ?? [], " via section #{$s->id}");
                }
                if (trim($usedBy) === '') {
                    $plan['classes'][] = ['id' => $dup->id, 'name' => $dup->name, 'keep' => $keep->id];
                    $deletedClassIds[] = $dup->id;
                } else {
                    $plan['blocked'][] = "Class #{$dup->id} \"{$dup->name}\" is a copy of #{$keep->id} but is in use:" . $usedBy;
                }
            }
        }

        // Duplicate sections inside each class that stays.
        $blockedCount = [];
        foreach ($sectionsByClass as $classId => $sections) {
            if (in_array($classId, $deletedClassIds, true)) {
                continue;
            }
            $className = $classes->firstWhere('id', $classId)?->name ?? "class #{$classId}";
            foreach ($sections->groupBy(fn ($s) => $this->sectionKey($s->name)) as $key => $group) {
                if ($group->count() < 2) {
                    continue;
                }
                $weight = fn ($s) => array_sum($sectionUse[$s->id] ?? []);
                $keep = $group->sort(fn ($x, $y) => [-$weight($x), $x->id] <=> [-$weight($y), $y->id])->first();

                foreach ($group->where('id', '!=', $keep->id) as $dup) {
                    $uses = $sectionUse[$dup->id] ?? [];
                    $other = array_diff_key($uses, [self::MOVABLE => 1]);
                    if ($other) {
                        $blockedCount["{$className}|{$key}"]['n'] = ($blockedCount["{$className}|{$key}"]['n'] ?? 0) + 1;
                        $blockedCount["{$className}|{$key}"]['rows'] = ($blockedCount["{$className}|{$key}"]['rows'] ?? 0) + array_sum($other);
                        $blockedCount["{$className}|{$key}"]['tables'] = array_unique(array_merge($blockedCount["{$className}|{$key}"]['tables'] ?? [], array_keys($other)));
                        $blockedCount["{$className}|{$key}"]['keep'] = $keep->id;
                        continue;
                    }
                    if (!empty($uses[self::MOVABLE])) {
                        $plan['moves'][] = ['from' => $dup->id, 'to' => $keep->id, 'students' => $uses[self::MOVABLE], 'class' => $className];
                    }
                    $plan['sections'][] = ['id' => $dup->id, 'name' => $dup->name, 'keep' => $keep->id, 'class' => $className];
                }
            }
        }
        foreach ($blockedCount as $k => $b) {
            [$cls, $key] = explode('|', $k);
            $plan['blocked'][] = sprintf('%s: %d extra "%s" section(s) hold %d record(s) in %s (the section to keep would be #%d); decide whether they are copies.', $cls, $b['n'], $key, $b['rows'], implode(', ', $b['tables']), $b['keep']);
        }

        return $plan;
    }

    /** "Section A", "section a" and "A" are the same section. */
    private function sectionKey(string $name): string
    {
        return mb_strtoupper(trim(preg_replace('/^\s*section\s+/i', '', $name)));
    }

    /** @return array<int, array<string, int>> id => [table => rows] */
    private function countBy(array $tables, string $column): array
    {
        $out = [];
        foreach ($tables as $t) {
            foreach (DB::table($t)->whereNotNull($column)->selectRaw("{$column} as ref, COUNT(*) as n")->groupBy($column)->get() as $r) {
                $out[$r->ref][$t] = (int) $r->n;
            }
        }

        return $out;
    }

    private function describe(array $uses, string $via = ''): string
    {
        $parts = [];
        foreach ($uses as $table => $n) {
            $parts[] = "{$table}={$n}";
        }

        return $parts ? ' ' . implode(', ', $parts) . $via . ';' : '';
    }

    /** @return list<string> tables that have the column */
    private function tablesWith(string $column, array $except): array
    {
        $driver = DB::getDriverName();
        $tables = $driver === 'sqlite'
            ? DB::table('sqlite_master')->where('type', 'table')->pluck('name')
            : collect(DB::select('SHOW TABLES'))->map(fn ($r) => array_values((array) $r)[0]);

        return $tables->reject(fn ($t) => in_array($t, $except, true))->filter(fn ($t) => Schema::hasColumn($t, $column))->values()->all();
    }

    private function backup(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->warn('Not SQLite: no automatic backup made. Make sure you have a database backup.');

            return;
        }
        $path = config('database.connections.sqlite.database');
        if ($path && $path !== ':memory:' && is_file($path)) {
            $copy = $path . '.bak-before-class-dedupe-' . now()->format('Ymd-His');
            copy($path, $copy);
            $this->line("Backup written: {$copy}");
        }
    }
}
