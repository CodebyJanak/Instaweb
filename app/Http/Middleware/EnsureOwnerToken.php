<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Anonymous ownership: every browser session gets a random token.
 * Sites are tied to it, so no login is needed for the assignment scope.
 */
class EnsureOwnerToken
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('owner_token')) {
            $request->session()->put('owner_token', Str::random(40));
        }

        return $next($request);
    }
}
