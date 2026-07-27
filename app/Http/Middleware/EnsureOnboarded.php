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
     * Route name prefixes that stay reachable while the 201 File is being
     * completed: every self-service 201 endpoint, plus logout.
     *
     * @var list<string>
     */
    private array $fileCompletionPrefixes = [
        'my.pds.',
        'my.educations.',
        'my.work-experiences.',
        'my.trainings.',
        'my.eligibilities.',
        'my.voluntary-works.',
        'my.children.',
        'my.references.',
        'my.skills.',
        'my.documents.',
        'my.change-requests.',
    ];

    /**
     * Force freshly invited staff to set a password and complete onboarding.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $routeName = $request->route()?->getName();

        if ($user !== null && $user->needsOnboarding() && ! in_array($routeName, $this->allowed, true)) {
            return redirect()->route('onboarding.show');
        }

        // A new hire finishes onboarding by certifying, so they stay on the
        // 201 File until they do. Every 201 route is reachable, which is what
        // makes it resumable -- fill in a section, leave, come back.
        //
        // Staff who were already working when the declaration was introduced
        // are NOT held here. They are prompted instead; withholding the time
        // clock and leave over a consent form would stop them working.
        if ($user !== null && $user->mustCertifyBeforeUsingApp() && ! $this->isFileCompletionRoute($routeName)) {
            return redirect()->route('my.pds.show');
        }

        return $next($request);
    }

    /**
     * Whether this route is part of completing the 201 File.
     */
    private function isFileCompletionRoute(?string $routeName): bool
    {
        if ($routeName === null) {
            return false;
        }

        if (in_array($routeName, ['logout', 'profile.edit', 'profile.update'], true)) {
            return true;
        }

        foreach ($this->fileCompletionPrefixes as $prefix) {
            if (str_starts_with($routeName, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
