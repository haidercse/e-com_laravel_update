<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Resources\V2\GeneralSettingCollection;

class GeneralSettingController extends Controller
{
    public function index()
    {
        // There is no general_settings table; these values live in business_settings.
        $settings = (object) [
            'logo' => uploaded_asset(get_setting('header_logo')),
            'site_name' => get_setting('site_name') ?: get_setting('website_name'),
            'address' => get_setting('contact_address'),
            'description' => get_setting('about_us_description'),
            'phone' => get_setting('contact_phone'),
            'email' => get_setting('contact_email'),
            'facebook' => get_setting('facebook_link'),
            'twitter' => get_setting('twitter_link'),
            'instagram' => get_setting('instagram_link'),
            'youtube' => get_setting('youtube_link'),
            'google_plus' => get_setting('google_plus_link'),
        ];

        return new GeneralSettingCollection(collect([$settings]));
    }
}
