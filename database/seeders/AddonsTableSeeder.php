<?php

namespace Database\Seeders;

use Database\Seeders\Support\SeedsDemoTable;
use Illuminate\Database\Seeder;

// Intentionally empty: No addons are installed. An addon row would switch on code paths whose tables do not exist.
class AddonsTableSeeder extends Seeder
{
    use SeedsDemoTable;

    public function run(): void
    {
        $this->seedDemoTable('addons', []);
    }
}
