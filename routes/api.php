<?php

use App\Http\Controllers\MobileConfigController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| The application is server-rendered through Inertia and has no public API.
| The one route here exists for the staff mobile shell, which has to ask
| something of the server before it has a session -- so it cannot use the web
| routes, all of which sit behind auth.
|
*/

Route::get('mobile/config', MobileConfigController::class)->name('mobile.config');
