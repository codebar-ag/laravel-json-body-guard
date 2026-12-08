<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

/**
 * @return array<string, string>
 */
function aboutJsonBodyGuard(): array
{
    Artisan::call('about', ['--only' => 'json body guard', '--json' => true]);

    return json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR)['json_body_guard'];
}

afterEach(function () {
    File::delete(config_path('laravel-json-body-guard.php'));
});

it('reports the package defaults in php artisan about', function () {
    expect(aboutJsonBodyGuard())->toBe([
        'enabled' => 'ENABLED',
        'front_controller' => 'NOT GUARDED',
        'max_body_size' => '64 KB',
        'allowed_paths' => 'none',
    ]);
});

it('reports the published config', function () {
    File::put(config_path('laravel-json-body-guard.php'), "<?php\n\nreturn ['enabled' => false, 'max_bytes' => 1024, 'allow' => ['/webhooks/*', '/api/graphql']];\n");

    expect(aboutJsonBodyGuard())->toBe([
        'enabled' => 'DISABLED',
        'front_controller' => 'NOT GUARDED',
        'max_body_size' => '1 KB',
        'allowed_paths' => '/webhooks/*, /api/graphql',
    ]);
});
