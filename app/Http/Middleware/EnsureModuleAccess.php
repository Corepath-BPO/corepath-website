<?php

namespace App\Http\Middleware;

use App\Enums\Module;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleAccess
{
    /**
     * Block admin routes whose owning module the user has not been granted.
     *
     * Unmapped admin routes fail open: a new admin section must be added to
     * Module::routeGroups() to be gated. Every current group is mapped.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->route()?->getName();

        $module = $routeName !== null ? Module::fromRouteName($routeName) : null;

        if ($module !== null && $request->user()?->canAccessModule($module) !== true) {
            abort(403);
        }

        return $next($request);
    }
}
