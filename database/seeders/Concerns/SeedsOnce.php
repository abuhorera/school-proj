<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Helpers that make a seeder safe to run twice.
 *
 * Most of these demo tables have no unique index, so `insertOrIgnore` cannot help: the
 * row has to be looked up by whatever column actually identifies it. Each helper takes
 * that key and leaves the payload untouched.
 *
 * See tests/Feature/SeederIdempotencyTest.php, which runs every seeder twice and fails
 * if any table grows.
 */
trait SeedsOnce
{
    /**
     * Inserts a row once and returns its id.
     *
     * @param  string|string[]  $key  the column(s) that identify the row
     */
    protected function onceId(string $table, string|array $key, array $row): int
    {
        $id = DB::table($table)->where($this->keyOf($key, $row))->value('id');

        return $id ? (int) $id : (int) DB::table($table)->insertGetId($row);
    }

    /**
     * Inserts each row once. Accepts a single row or a list of rows, so it is a drop-in
     * for both `insert([...])` and `insert([[...], [...]])`.
     *
     * @param  string|string[]  $key  the column(s) that identify a row
     */
    protected function onceEach(string $table, string|array $key, array $rows): void
    {
        foreach (array_is_list($rows) ? $rows : [$rows] as $row) {
            if (!DB::table($table)->where($this->keyOf($key, $row))->exists()) {
                DB::table($table)->insert($row);
            }
        }
    }

    /**
     * True when this table already holds a row matching the key — for guarding a block of
     * demo content that has no natural key of its own (random responses, marks, scans).
     *
     * @param  array<string, mixed>  $where
     */
    protected function alreadySeeded(string $table, array $where): bool
    {
        return DB::table($table)->where($where)->exists();
    }

    /**
     * @param  string|string[]  $key
     * @return array<string, mixed>
     */
    private function keyOf(string|array $key, array $row): array
    {
        $where = [];
        foreach ((array) $key as $column) {
            $where[$column] = $row[$column] ?? null;
        }

        return $where;
    }
}
