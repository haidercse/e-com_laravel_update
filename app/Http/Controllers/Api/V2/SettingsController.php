<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Resources\V2\SettingsCollection;
use App\Models\AppSettings;
use Illuminate\Support\Facades\Schema;

class SettingsController extends Controller
{
    public function index()
    {
        if (Schema::hasTable('app_settings')) {
            return new SettingsCollection(AppSettings::all());
        }

        // Without the app_settings table, build the same shape from business settings.
        $settings = (object) [
            'name' => get_setting('site_name') ?: get_setting('website_name'),
            'logo' => uploaded_asset(get_setting('header_logo')),
            'facebook' => get_setting('facebook_link'),
            'twitter' => get_setting('twitter_link'),
            'instagram' => get_setting('instagram_link'),
            'youtube' => get_setting('youtube_link'),
            'google_plus' => get_setting('google_plus_link'),
            'currency_format' => get_setting('symbol_format'),
        ];

        return new SettingsCollection(collect([$settings]));
    }
}
