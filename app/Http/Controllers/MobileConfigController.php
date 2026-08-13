<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * What the mobile shell asks the server before it opens a window.
 *
 * Two jobs in one request. It answers "is the server reachable", which is what
 * decides between the real app and the shell's offline screen. And it carries
 * the minimum client version, which -- with no auto-updater configured -- is
 * the only lever anyone has over a build already installed on a phone.
 *
 * Deliberately unauthenticated: it is asked before anybody has signed in, and
 * it says nothing a signed-out visitor could not already learn by loading the
 * login page.
 */
class MobileConfigController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'client' => [
                // Null means "any version is fine". Set it to force an upgrade.
                'minimum_version' => config('mobile.minimum_version'),
                'download_url' => config('mobile.download_url'),
            ],
        ]);
    }
}
