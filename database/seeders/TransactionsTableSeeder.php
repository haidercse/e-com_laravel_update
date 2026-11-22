<?php

namespace Database\Seeders;

use Database\Seeders\Support\SeedsDemoTable;
use Illuminate\Database\Seeder;

// Intentionally empty: M-Pesa gateway records are written by the gateway callback only.
class TransactionsTableSeeder extends Seeder
{
    use SeedsDemoTable;

    public function run(): void
    {
        $this->seedDemoTable('transactions', []);
    }
}
