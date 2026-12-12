<?php

namespace Elcreator\aSocialAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the identity provider's Referer off the page a sign-in lands on.
 *
 * A browser keeps the original Referer across a redirect: after Google's consent
 * screen the request that lands on /manager/ still says `Referer: accounts.google.com`,
 * and the core's manager referer check (validate_referer) answers "Request blocked".
 * A `Referrer-Policy` header on the redirect is not enough, because a server-wide
 * `add_header Referrer-Policy …` is sent after it and the browser obeys the last one.
 *
 * So a redirect answering a cross-site request becomes a 200 page that navigates on
 * by itself with `<meta name="referrer" content="no-referrer">`: the next request
 * carries no Referer, and the core lets a GET without one through. Cookies and other
 * headers the redirect set are kept.
 */
class NoReferrerOnRedirect
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (!$response instanceof Response || !$response->isRedirection()) {
            return $response;
        }

        $response->headers->set('Referrer-Policy', 'no-referrer');

        $target = (string) $response->headers->get('Location', '');

        if ($target === '' || !self::crossSite($request)) {
            return $response;
        }

        $url = htmlspecialchars($target, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $js = json_encode($target, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $response->headers->remove('Location');
        $response->headers->set('Content-Type', 'text/html; charset=UTF-8');
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->setStatusCode(200);
        $response->setContent('<!DOCTYPE html><html><head><meta charset="utf-8">'
            . '<meta name="referrer" content="no-referrer">'
            . '<meta http-equiv="refresh" content="0;url=' . $url . '">'
            . '<title>Signing in…</title></head><body>'
            . '<script>location.replace(' . $js . ');</script>'
            . '<p><a href="' . $url . '" rel="noreferrer">Continue</a></p></body></html>');

        return $response;
    }

    /** The request came from another site: an identity provider's redirect or form_post. */
    private static function crossSite(Request $request): bool
    {
        $fetchSite = strtolower((string) $request->headers->get('Sec-Fetch-Site', ''));

        if ($fetchSite !== '') {
            return $fetchSite === 'cross-site';
        }

        $referer = (string) $request->headers->get('Referer', '');

        if ($referer === '') {
            return false;
        }

        return strcasecmp((string) parse_url($referer, PHP_URL_HOST), $request->getHost()) !== 0;
    }
}
