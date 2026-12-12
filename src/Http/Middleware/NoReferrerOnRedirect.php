<?php

namespace Elcreator\aSocialAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends `Referrer-Policy: no-referrer` with every redirect this package answers.
 *
 * A browser keeps the original Referer across a redirect: after Google's consent
 * screen the request that lands on /manager/ still says `Referer: accounts.google.com`,
 * and the core's manager referer check (validate_referer) answers "Request blocked".
 * A policy on the redirect response itself drops the header for the next hop, and
 * the core lets a GET without a Referer through.
 */
class NoReferrerOnRedirect
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if ($response instanceof Response && $response->isRedirection()) {
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        return $response;
    }
}
