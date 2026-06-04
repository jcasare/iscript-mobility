<?php

return [

    'name' => env('BRAND_NAME', env('APP_NAME', 'Mobility Platform')),

    'legal_name' => env('BRAND_LEGAL_NAME', env('BRAND_NAME', env('APP_NAME', 'Mobility Platform'))),

    'support_email' => env('BRAND_SUPPORT_EMAIL'),

    'support_phone' => env('BRAND_SUPPORT_PHONE'),

    'support_phone_alt' => env('BRAND_SUPPORT_PHONE_ALT'),

    'address' => env('BRAND_ADDRESS'),

    'default_currency' => env('DEFAULT_CURRENCY', 'GHS'),

    'default_locale' => env('APP_LOCALE', 'en'),

    'default_timezone' => env('APP_TIMEZONE', 'Africa/Accra'),

];
