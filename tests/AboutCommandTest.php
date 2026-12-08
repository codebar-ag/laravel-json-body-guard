<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

afterEach(function () {
    File::delete(config_path('json-body-guard.php'));
});

it('reports the package defaults in php artisan about', function () {
    $this->artisan('about', ['--only' => 'json body guard', '--json' => true])
        ->expectsOutputToContain('"enabled":"ENABLED"')
        ->expectsOutputToContain('"front_controller":"NOT GUARDED"')
        ->expectsOutputToContain('"max_body_size":"64 KB"')
        ->expectsOutputToContain('"allowed_paths":"none"')
        ->assertSuccessful();
});

it('reports the published config', function () {
    File::put(config_path('json-body-guard.php'), "<?php\n\nreturn ['enabled' => false, 'max_bytes' => 1024, 'allow' => ['/webhooks/*', '/api/graphql']];\n");

    $this->artisan('about', ['--only' => 'json body guard', '--json' => true])
        ->expectsOutputToContain('"enabled":"DISABLED"')
        ->expectsOutputToContain('"max_body_size":"1 KB"')
        ->expectsOutputToContain('"allowed_paths":"\/webhooks\/*, \/api\/graphql"')
        ->assertSuccessful();
});
