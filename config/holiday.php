<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Driver Default
    |--------------------------------------------------------------------------.
    */
    'default' => env('HOLIDAY_API_DRIVER'),

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Per Driver
    |--------------------------------------------------------------------------
    */
    'drivers' => [

        // api.co.id
        'api_co_id' => [
            'url'     => env('HOLIDAY_API_COID_URL', 'https://use.api.co.id'),
            'key'     => env('HOLIDAY_API_COID_KEY', ''),
            'timeout' => (int) env('HOLIDAY_API_COID_TIMEOUT', 15),
        ],
    ],

];
