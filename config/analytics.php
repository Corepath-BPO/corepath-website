<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Google Analytics 4
    |--------------------------------------------------------------------------
    |
    | The GA4 measurement ID (format: G-XXXXXXXXXX). When set, the gtag.js
    | snippet is rendered in the <head> of every page. Leave empty to
    | disable tracking entirely (e.g. in local dev).
    |
    */

    'ga_measurement_id' => env('GA_MEASUREMENT_ID'),

    /*
    |--------------------------------------------------------------------------
    | Apollo.io Website Tracker
    |--------------------------------------------------------------------------
    |
    | The Apollo website tracker app ID. When set, the Apollo tracker
    | snippet is rendered in the <head> of every page. Leave empty to
    | disable tracking entirely (e.g. in local dev).
    |
    */

    'apollo_app_id' => env('APOLLO_APP_ID'),

];
