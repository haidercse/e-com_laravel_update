<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * CountriesTableSeeder, StatesTableSeeder and CitiesTableSeeder import every
 * location as inactive (status 0), which leaves the address form with no
 * countries to choose. This turns on Bangladesh with all of its states and
 * cities, the market this demo store sells to.
 */
class LocationsDemoSeeder extends Seeder
{
    public const COUNTRY_ID = 18; // Bangladesh

    public function run(): void
    {
        DB::table('countries')->where('id', self::COUNTRY_ID)->update(['status' => 1]);

        $stateIds = DB::table('states')->where('country_id', self::COUNTRY_ID)->pluck('id');
        DB::table('states')->whereIn('id', $stateIds)->update(['status' => 1]);
        DB::table('cities')->whereIn('state_id', $stateIds)->update(['status' => 1]);

        // Delivery charge per city (used when shipping is set to area wise).
        DB::table('cities')->whereIn('state_id', $stateIds)->update(['cost' => 120]);
        DB::table('cities')->where('state_id', 348)->update(['cost' => 60]); // Dhaka
    }
}
