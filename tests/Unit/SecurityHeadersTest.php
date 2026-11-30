<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;

uses(Tests\TestCase::class);

test('security headers allow microphone access on this site', function () {
    $request = Request::create('/');
    $response = app(SecurityHeaders::class)->handle($request, fn () => response('OK'));

    expect($response->headers->get('Permissions-Policy'))
        ->toContain('microphone=(self)');
});
