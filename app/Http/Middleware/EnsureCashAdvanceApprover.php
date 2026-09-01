<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCashAdvanceApprover
{
    /**
     * Restrict cash advance review to the people named in config.
     *
     * Answers 404 rather than 403. A 403 confirms the page is there and that
     * somebody else can see it, which is a fact worth withholding when the
     * whole point is that colleagues cannot tell who has asked to borrow
     * money. To anyone not named, the feature does not exist.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->isCashAdvanceApprover(), Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
