<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SignatureStorage
{
    /**
     * Decode a base64 PNG data URL and store it on the private disk.
     *
     * Returns the stored path, or null when the payload is empty or not a PNG data URL.
     */
    public static function store(?string $dataUrl, string $prefix = 'signature'): ?string
    {
        if ($dataUrl === null || $dataUrl === '') {
            return null;
        }

        if (! preg_match('/^data:image\/png;base64,/', $dataUrl)) {
            return null;
        }

        $encoded = substr($dataUrl, strlen('data:image/png;base64,'));
        $binary = base64_decode(strtr($encoded, ' ', '+'), true);

        if ($binary === false) {
            return null;
        }

        $path = 'signatures/'.$prefix.'-'.Str::uuid()->toString().'.png';
        Storage::disk('local')->put($path, $binary);

        return $path;
    }
}
