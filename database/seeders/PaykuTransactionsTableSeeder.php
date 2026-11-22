<?php

namespace Database\Seeders;

use Database\Seeders\Support\SeedsDemoTable;
use Illuminate\Database\Seeder;

// Intentionally empty: Payku gateway records are written by the gateway callback only.
class PaykuTransactionsTableSeeder extends Seeder
{
    use SeedsDemoTable;

    public function run(): void
    {
        $this->seedDemoTable('payku_transactions', []);
    }
}
