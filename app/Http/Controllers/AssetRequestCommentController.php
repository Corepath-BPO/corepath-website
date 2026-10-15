<?php

namespace App\Http\Controllers;

use App\Models\AssetRequest;
use App\Support\AssetRequestThread;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Adding to the conversation on an asset request.
 *
 * One door for the requester's supervisor and Inventory, so there is a single
 * idea of who may take part. The requester reads the thread but cannot post.
 */
class AssetRequestCommentController extends Controller
{
    public function store(Request $request, AssetRequest $assetRequest): RedirectResponse
    {
        $assetRequest->loadMissing('employee');

        abort_unless(AssetRequestThread::canComment($request->user(), $assetRequest), SymfonyResponse::HTTP_FORBIDDEN);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $assetRequest->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return back();
    }
}
