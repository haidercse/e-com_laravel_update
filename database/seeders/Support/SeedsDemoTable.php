<?php

namespace Database\Seeders\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Replaces a table's rows with the matching rows from DemoData. */
trait SeedsDemoTable
{
    protected function seedDemoTable(string $table, ?array $rows = null): void
    {
        $rows ??= DemoData::rows($table);

        Schema::disableForeignKeyConstraints();
        DB::table($table)->truncate();
        foreach (array_chunk($rows, 300) as $chunk) {
            DB::table($table)->insert($chunk);
        }
        Schema::enableForeignKeyConstraints();
    }
}
