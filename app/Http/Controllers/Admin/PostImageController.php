<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostImageController extends Controller
{
    /**
     * Store an image dropped, pasted, or picked inside the article editor.
     *
     * Answers with JSON rather than a redirect because the editor calls this
     * directly and needs the stored URL back to insert the image at the cursor.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ]);

        return response()->json([
            'url' => ImageStorage::storePublicly($request->file('image'), 'post-images'),
        ]);
    }
}
