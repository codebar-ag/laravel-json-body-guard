<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;

/*
 * Canary: the guard has to run in public/index.php because Request::capture() decodes a JSON body
 * before routing and middleware. If Laravel ever stops doing that, this test fails, and a middleware
 * would be enough.
 */
it('decodes a json body while laravel captures the request', function () {
    $symfony = SymfonyRequest::create('/', 'POST', server: ['CONTENT_TYPE' => 'application/json'], content: '{"a":1,"b":2}');

    $request = Request::createFromBase($symfony);

    expect($request->request->all())->toBe(['a' => 1, 'b' => 2]);
});
