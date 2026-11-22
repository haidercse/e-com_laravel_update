<?php

namespace Database\Seeders;

use Database\Seeders\Support\SeedsDemoTable;
use Illuminate\Database\Seeder;

// Intentionally empty: API login tokens are created when a user signs in; seeded tokens would be live credentials.
class PersonalAccessTokensTableSeeder extends Seeder
{
    use SeedsDemoTable;

    public function run(): void
    {
        $this->seedDemoTable('personal_access_tokens', []);
    }
}
