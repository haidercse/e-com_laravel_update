<?php

namespace Database\Seeders;

use Database\Seeders\Support\SeedsDemoTable;
use Illuminate\Database\Seeder;

class ProductTranslationsTableSeeder extends Seeder
{
    use SeedsDemoTable;

    public function run(): void
    {
        $this->seedDemoTable('product_translations');
    }
}
