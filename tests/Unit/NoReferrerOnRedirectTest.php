<?php

use Elcreator\aSocialAuth\Http\Middleware\NoReferrerOnRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Cookie;

function callbackRequest(array $server): Request
{
    return Request::create('https://example.test/asocialauth/google/callback/', 'GET', [], [], [], $server);
}

function runNoReferrer(Request $request, $response)
{
    return (new NoReferrerOnRedirect())->handle($request, fn () => $response);
}

describe('landing after a provider redirect', function () {
    it('turns the redirect answering a cross-site callback into a no-referrer bounce page', function () {
        $redirect = new RedirectResponse('https://example.test/manager/?a=1&b="2"');
        $redirect->headers->setCookie(Cookie::create('evo_session', 'abc'));

        $response = runNoReferrer(callbackRequest(['HTTP_REFERER' => 'https://accounts.google.com/']), $redirect);

        expect($response->getStatusCode())->toBe(200)
            ->and($response->headers->has('Location'))->toBeFalse()
            ->and($response->getContent())->toContain('<meta name="referrer" content="no-referrer">')
            ->and($response->getContent())->toContain('url=https://example.test/manager/?a=1&amp;b=&quot;2&quot;')
            ->and($response->getContent())->toContain('location.replace("https://example.test/manager/?a=1\u0026b=\u00222\u0022")')
            ->and($response->headers->getCookies()[0]->getName())->toBe('evo_session');
    });

    it('trusts Sec-Fetch-Site over the Referer', function () {
        $response = runNoReferrer(callbackRequest(['HTTP_SEC_FETCH_SITE' => 'cross-site']), new RedirectResponse('https://example.test/'));
        expect($response->getStatusCode())->toBe(200);

        $response = runNoReferrer(callbackRequest(['HTTP_SEC_FETCH_SITE' => 'same-origin', 'HTTP_REFERER' => 'https://accounts.google.com/']), new RedirectResponse('https://example.test/'));
        expect($response->getStatusCode())->toBe(302);
    });

    it('keeps an ordinary redirect for same-site requests, with the policy header', function () {
        $response = runNoReferrer(callbackRequest(['HTTP_REFERER' => 'https://example.test/login/']), new RedirectResponse('https://example.test/manager/'));

        expect($response->getStatusCode())->toBe(302)
            ->and($response->headers->get('Referrer-Policy'))->toBe('no-referrer');
    });

    it('leaves non-redirect responses alone', function () {
        $response = runNoReferrer(callbackRequest(['HTTP_REFERER' => 'https://accounts.google.com/']), new Response('ok'));

        expect($response->getStatusCode())->toBe(200)
            ->and($response->headers->has('Referrer-Policy'))->toBeFalse();
    });

    it('is applied to the package route group', function () {
        expect(file_get_contents(__DIR__ . '/../../src/Http/routes.php'))->toContain('NoReferrerOnRedirect::class');
    });
});
