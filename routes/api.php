<?php

use App\Http\Controllers\CoreSchedWebhookController;
use App\Http\Controllers\MobileConfigController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| The application is server-rendered through Inertia and has no public API.
| The routes here are for callers with no session: the staff mobile shell,
| which has to ask something of the server before it signs in, and CoreSched,
| which reports bookings and proves itself by signature.
|
*/

Route::get('mobile/config', MobileConfigController::class)->name('mobile.config');

// Not throttled on purpose: CoreSched does not retry a 4xx, so a 429 would
// lose the lead.
Route::post('webhooks/coresched', CoreSchedWebhookController::class)
    ->middleware('coresched.signature')
    ->name('webhooks.coresched');
