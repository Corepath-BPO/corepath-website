<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mobile Client Gate
    |--------------------------------------------------------------------------
    |
    | The staff mobile app is a thin native shell whose webview opens this
    | server. It asks GET /api/mobile/config on launch, and these two values
    | are the whole of the answer.
    |
    | 'minimum_version' is the only control anyone has over a build already on
    | somebody's phone: set it above a shipped version and that build shows an
    | update-required screen instead of the app. Null means any version is
    | accepted, which is the right default until a release is actually out.
    |
    | 'download_url' is where that screen sends people. Internal distribution,
    | so it points at TestFlight or the signed APK rather than a store listing.
    |
    */

    'minimum_version' => env('MOBILE_MINIMUM_VERSION'),

    'download_url' => env('MOBILE_DOWNLOAD_URL'),

];
