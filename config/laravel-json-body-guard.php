<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| JSON Body Guard
|--------------------------------------------------------------------------
|
| This file is read by public/index.php before Laravel boots, so it must
| return a plain array: env(), config() and helpers are not available yet.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Enabled
    |--------------------------------------------------------------------------
    |
    | When disabled, every request passes through untouched.
    |
    */

    'enabled' => true,

    /*
    |--------------------------------------------------------------------------
    | Maximum Body Size
    |--------------------------------------------------------------------------
    |
    | The largest JSON body, in bytes, accepted on an allowed path. Larger
    | bodies are rejected with 413 Payload Too Large.
    |
    */

    'max_bytes' => 64 * 1024,

    /*
    |--------------------------------------------------------------------------
    | Allowed Paths
    |--------------------------------------------------------------------------
    |
    | The URL paths that accept a JSON body. A "*" matches any characters,
    | including slashes. JSON bodies on any other path are rejected with
    | 415 Unsupported Media Type. An empty list rejects JSON everywhere.
    |
    */

    'allow' => [
        // '/webhooks/*',
        // '/api/graphql',
    ],

];
