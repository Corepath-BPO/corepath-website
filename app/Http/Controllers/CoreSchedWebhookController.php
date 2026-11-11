<?php

namespace App\Http\Controllers;

use App\Http\Requests\CoreSchedWebhookRequest;
use App\Support\CoreSchedBookingSync;
use Illuminate\Http\JsonResponse;

/**
 * Receives CoreSched's booking events, so a call booked there is a lead here.
 */
class CoreSchedWebhookController extends Controller
{
    public function __invoke(CoreSchedWebhookRequest $request, CoreSchedBookingSync $sync): JsonResponse
    {
        return response()->json([
            'result' => $sync->receive(
                $request->string('event')->toString(),
                $request->integer('sequence'),
                $request->validated('booking'),
            ),
        ]);
    }
}
