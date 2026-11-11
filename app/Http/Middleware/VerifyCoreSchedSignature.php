<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Proves a webhook came from CoreSched.
 *
 * The signature is an HMAC over "{timestamp}.{raw body}" with the shared
 * secret, so a captured body cannot be replayed later with a fresh timestamp.
 *
 * No secret configured answers 503 rather than 401: CoreSched retries a 5xx
 * for about eight hours but drops a 4xx, so a booking made before the secret
 * is in place still arrives once it is.
 */
class VerifyCoreSchedSignature
{
    public const SIGNATURE_HEADER = 'X-Bookings-Signature';

    public const TIMESTAMP_HEADER = 'X-Bookings-Timestamp';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.coresched.webhook_secret');

        abort_if($secret === '', Response::HTTP_SERVICE_UNAVAILABLE, 'CoreSched webhooks are not configured.');

        $timestamp = (string) $request->header(self::TIMESTAMP_HEADER);
        $presented = (string) $request->header(self::SIGNATURE_HEADER);

        abort_if(! ctype_digit($timestamp) || $presented === '', Response::HTTP_UNAUTHORIZED, 'Missing webhook signature.');

        $age = abs(now()->getTimestamp() - (int) $timestamp);

        abort_if($age > (int) config('services.coresched.timestamp_tolerance'), Response::HTTP_UNAUTHORIZED, 'Stale webhook signature.');

        $expected = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

        abort_unless(hash_equals($expected, $presented), Response::HTTP_UNAUTHORIZED, 'Invalid webhook signature.');

        return $next($request);
    }
}
