<?php

declare(strict_types=1);

use CodebarAg\JsonBodyGuard\JsonBodyGuard;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->publicPath = sys_get_temp_dir().'/json-body-guard-public-'.bin2hex(random_bytes(4));
    File::ensureDirectoryExists($this->publicPath);
    $this->app->usePublicPath($this->publicPath);

    File::delete(config_path('laravel-json-body-guard.php'));
});

afterEach(function () {
    File::deleteDirectory($this->publicPath);
    File::delete(config_path('laravel-json-body-guard.php'));
});

it('publishes the config and guards public/index.php', function () {
    File::put(public_path('index.php'), "<?php\n\nuse Illuminate\\Http\\Request;\n\nrequire __DIR__.'/../vendor/autoload.php';\n\nRequest::capture();\n");

    $this->artisan('json-body-guard:install')
        ->expectsOutputToContain('Config file published')
        ->expectsOutputToContain('The guard was added to [public/index.php]')
        ->assertSuccessful();

    expect(File::get(config_path('laravel-json-body-guard.php')))->toBe(File::get(JsonBodyGuard::DEFAULT_CONFIG_FILE))
        ->and(File::get(public_path('index.php')))->toContain('JsonBodyGuard::fromConfigFile');
});

it('leaves an already guarded front controller alone', function () {
    File::put(public_path('index.php'), "<?php\n\nJsonBodyGuard::denyAll()->guard();\n");

    $this->artisan('json-body-guard:install')
        ->expectsOutputToContain('already registered')
        ->assertSuccessful();

    expect(File::get(public_path('index.php')))->toBe("<?php\n\nJsonBodyGuard::denyAll()->guard();\n");
});

it('keeps a published config unless forced', function () {
    File::put(public_path('index.php'), "<?php\n\nJsonBodyGuard::denyAll()->guard();\n");
    File::put(config_path('laravel-json-body-guard.php'), "<?php\n\nreturn ['allow' => ['/custom']];\n");

    $this->artisan('json-body-guard:install')->assertSuccessful();

    expect(File::get(config_path('laravel-json-body-guard.php')))->toContain('/custom');

    $this->artisan('json-body-guard:install', ['--force' => true])->assertSuccessful();

    expect(File::get(config_path('laravel-json-body-guard.php')))->toBe(File::get(JsonBodyGuard::DEFAULT_CONFIG_FILE));
});

it('prints the lines to add when it cannot patch the front controller', function () {
    $this->artisan('json-body-guard:install')
        ->expectsOutputToContain('Could not find the Composer autoloader')
        ->expectsOutputToContain('use CodebarAg\JsonBodyGuard\JsonBodyGuard;')
        ->assertFailed();
});
