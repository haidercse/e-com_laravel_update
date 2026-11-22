<?php

namespace Database\Seeders;

use Database\Seeders\Support\SeedsDemoTable;
use Illuminate\Database\Seeder;

// Intentionally empty: ProxyPay gateway records are written by the gateway callback only.
class ProxypayPaymentsTableSeeder extends Seeder
{
    use SeedsDemoTable;

    public function run(): void
    {
        $this->seedDemoTable('proxypay_payments', []);
    }
}
