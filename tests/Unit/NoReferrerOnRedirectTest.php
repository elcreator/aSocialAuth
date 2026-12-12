<?php

use Elcreator\aSocialAuth\Http\Middleware\NoReferrerOnRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

describe('Referrer-Policy on redirects', function () {
    it('drops the provider Referer on the redirect into the manager', function () {
        $request = Request::create('/asocialauth/callback/google', 'GET', [], [], [], ['HTTP_REFERER' => 'https://accounts.google.com/']);

        $response = (new NoReferrerOnRedirect())->handle($request, fn () => new RedirectResponse('https://example.test/manager/'));

        expect($response->headers->get('Referrer-Policy'))->toBe('no-referrer');
    });

    it('leaves non-redirect responses alone', function () {
        $response = (new NoReferrerOnRedirect())->handle(Request::create('/x'), fn () => new Response('ok'));

        expect($response->headers->has('Referrer-Policy'))->toBeFalse();
    });

    it('is applied to the package route group', function () {
        $routes = file_get_contents(__DIR__ . '/../../src/Http/routes.php');

        expect($routes)->toContain('NoReferrerOnRedirect::class');
    });
});
