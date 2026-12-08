<?php

declare(strict_types=1);

use CodebarAg\LaravelJsonBodyGuard\Support\FrontController;

function laravelIndex(): string
{
    return <<<'PHP'
        <?php

        use Illuminate\Foundation\Application;
        use Illuminate\Http\Request;

        define('LARAVEL_START', microtime(true));

        // Determine if the application is in maintenance mode...
        if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
            require $maintenance;
        }

        // Register the Composer autoloader...
        require __DIR__.'/../vendor/autoload.php';

        // Bootstrap Laravel and handle the request...
        /** @var Application $app */
        $app = require_once __DIR__.'/../bootstrap/app.php';

        $app->handleRequest(Request::capture());

        PHP;
}

function frontController(string $contents): FrontController
{
    $path = sys_get_temp_dir().'/json-body-guard-'.bin2hex(random_bytes(4)).'.php';
    file_put_contents($path, $contents);

    test()->beforeApplicationDestroyed(fn () => @unlink($path));

    return new FrontController($path);
}

it('adds the guard after the autoloader and before the request is captured', function () {
    $frontController = frontController(laravelIndex());

    expect($frontController->isGuarded())->toBeFalse()
        ->and($frontController->install())->toBeTrue()
        ->and($frontController->isGuarded())->toBeTrue();

    $contents = (string) file_get_contents($frontController->path());

    expect($contents)
        ->toContain("<?php\n\nuse CodebarAg\\LaravelJsonBodyGuard\\JsonBodyGuard;\nuse Illuminate\\Foundation\\Application;")
        ->toContain("require __DIR__.'/../vendor/autoload.php';\n\n// Reject JSON bodies")
        ->and(strpos($contents, 'JsonBodyGuard::fromConfigFile'))->toBeLessThan(strpos($contents, 'Request::capture()'));

    exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($frontController->path()), result_code: $exitCode);

    expect($exitCode)->toBe(0);
});

it('is idempotent', function () {
    $frontController = frontController(laravelIndex());

    $frontController->install();
    $once = file_get_contents($frontController->path());
    $frontController->install();

    expect(file_get_contents($frontController->path()))->toBe($once);
});

it('patches the testbench skeleton, which loads a different autoloader', function () {
    $skeleton = (string) file_get_contents(dirname(__DIR__).'/vendor/orchestra/testbench-core/laravel/public/index.php');
    $frontController = frontController($skeleton);

    expect($frontController->install())->toBeTrue()
        ->and((string) file_get_contents($frontController->path()))->toContain("bootstrap/autoload.php';\n\n// Reject JSON bodies");
});

it('imports the class in a front controller without use statements', function () {
    $frontController = frontController("<?php\n\nrequire __DIR__.'/../vendor/autoload.php';\n\necho 'app';\n");

    expect($frontController->install())->toBeTrue()
        ->and((string) file_get_contents($frontController->path()))->toStartWith("<?php\n\nuse CodebarAg\\LaravelJsonBodyGuard\\JsonBodyGuard;\n\nrequire");
});

it('refuses to guess when there is no autoloader line', function () {
    $frontController = frontController("<?php\n\necho 'custom';\n");

    expect($frontController->install())->toBeFalse()
        ->and((string) file_get_contents($frontController->path()))->toBe("<?php\n\necho 'custom';\n");
});

it('reports a missing front controller', function () {
    $frontController = new FrontController(sys_get_temp_dir().'/missing-'.bin2hex(random_bytes(4)).'.php');

    expect($frontController->exists())->toBeFalse()
        ->and($frontController->isGuarded())->toBeFalse()
        ->and($frontController->install())->toBeFalse();
});
