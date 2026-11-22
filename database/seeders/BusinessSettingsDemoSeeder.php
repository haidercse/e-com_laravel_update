<?php

namespace Database\Seeders;

use Database\Seeders\Support\DemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Runs after BusinessSettingsTableSeeder (the full settings list) and points
 * the store's logo, sliders, banners and contact details at the demo data.
 */
class BusinessSettingsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        foreach (DemoData::rows('business_settings_demo') as $setting) {
            DB::table('business_settings')->updateOrInsert(
                ['type' => $setting['type']],
                ['value' => $setting['value'], 'updated_at' => $now]
            );
        }

        // get_setting() and get_system_default_currency() cache these values.
        Cache::forget('business_settings');
        Cache::forget('system_default_currency');
    }
}
