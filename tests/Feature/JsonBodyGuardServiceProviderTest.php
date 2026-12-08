<?php

declare(strict_types=1);

use CodebarAg\JsonBodyGuard\Enums\Reason;
use CodebarAg\JsonBodyGuard\JsonBodyGuard;
use CodebarAg\JsonBodyGuard\JsonBodyGuardServiceProvider;
use Illuminate\Support\ServiceProvider;

it('merges the package defaults into the config repository', function () {
    expect(config('laravel-json-body-guard.enabled'))->toBeTrue()
        ->and(config('laravel-json-body-guard.max_bytes'))->toBe(JsonBodyGuard::DEFAULT_MAX_BYTES)
        ->and(config('laravel-json-body-guard.allow'))->toBe([]);
});

it('ships a config file the guard can load before the framework boots', function () {
    $guard = JsonBodyGuard::fromConfigFile(JsonBodyGuard::DEFAULT_CONFIG_FILE);

    expect($guard->inspect(['REQUEST_URI' => '/', 'CONTENT_TYPE' => 'application/json', 'CONTENT_LENGTH' => '10'])?->reason)
        ->toBe(Reason::PathNotAllowed);
});

it('publishes the config file under its own tag', function () {
    $paths = ServiceProvider::pathsToPublish(JsonBodyGuardServiceProvider::class, 'json-body-guard-config');

    expect($paths)->toBe([JsonBodyGuard::DEFAULT_CONFIG_FILE => config_path('laravel-json-body-guard.php')]);
});

it('registers the install command', function () {
    $this->artisan('list')->expectsOutputToContain('json-body-guard:install')->assertSuccessful();
});
