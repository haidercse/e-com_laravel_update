<?php

namespace Database\Seeders;

use Database\Seeders\Support\SeedsDemoTable;
use Illuminate\Database\Seeder;

class ConversationsTableSeeder extends Seeder
{
    use SeedsDemoTable;

    public function run(): void
    {
        $this->seedDemoTable('conversations');
    }
}
