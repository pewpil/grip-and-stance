<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate the simulated admin area behind the demo session flag.
 */
class EnsureAdminAuthenticated
{
    /**
     * Redirect demo guests to the login page, remembering where they were going.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get(config('admin.session_key'))) {
            return redirect()->guest(route('admin.login'));
        }

        return $next($request);
    }
}
