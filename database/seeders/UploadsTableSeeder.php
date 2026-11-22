<?php

namespace Database\Seeders;

use Database\Seeders\Support\DemoData;
use Database\Seeders\Support\SeedImage;
use Database\Seeders\Support\SeedsDemoTable;
use Illuminate\Database\Seeder;

/**
 * Draws every demo image into public/uploads/all/seed (sizes as the admin
 * forms recommend) and registers it in the uploads table. The folder is
 * git-ignored, so the files are recreated on each seed.
 */
class UploadsTableSeeder extends Seeder
{
    use SeedsDemoTable;

    public function run(): void
    {
        $rows = [];
        foreach (DemoData::rows('uploads') as $row) {
            [$width, $height, $label, $caption, $withText] = $row['_render'];
            unset($row['_render']);
            $row['file_size'] = SeedImage::render($row['file_name'], $width, $height, $label, $caption, $withText);
            $rows[] = $row;
        }

        $this->seedDemoTable('uploads', $rows);
        $this->command?->info('Generated ' . count($rows) . ' images in public/' . SeedImage::DIRECTORY);
    }
}
