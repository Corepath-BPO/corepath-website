<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboarded
{
    /**
     * Routes that must remain reachable while onboarding is incomplete.
     *
     * @var list<string>
     */
    private array $allowed = [
        'onboarding.show',
        'onboarding.password',
        'onboarding.profile',
        'logout',
    ];

    /**
     * Force freshly invited staff to set a password and complete onboarding.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->needsOnboarding() && ! in_array($request->route()?->getName(), $this->allowed, true)) {
            return redirect()->route('onboarding.show');
        }

        return $next($request);
    }
}
