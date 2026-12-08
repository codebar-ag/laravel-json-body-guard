<?php

declare(strict_types=1);

namespace CodebarAg\JsonBodyGuard;

use CodebarAg\JsonBodyGuard\Commands\InstallCommand;
use CodebarAg\JsonBodyGuard\Support\FrontController;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\Number;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * The guard itself runs in public/index.php before Laravel boots. The provider publishes the config,
 * registers the install command and reports the guard's state in `php artisan about`.
 */
final class JsonBodyGuardServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-json-body-guard')
            ->hasConfigFile('laravel-json-body-guard')
            ->hasCommand(InstallCommand::class);
    }

    public function packageBooted(): void
    {
        if ($this->app->runningInConsole()) {
            AboutCommand::add('Json Body Guard', fn (): array => $this->about());
        }
    }

    /**
     * @return array<string, string>
     */
    private function about(): array
    {
        $guard = JsonBodyGuard::fromConfigFile($this->app->configPath('laravel-json-body-guard.php'));
        $frontController = new FrontController($this->app->publicPath('index.php'));

        return [
            'Enabled' => $guard->isEnabled() ? '<fg=green;options=bold>ENABLED</>' : '<fg=yellow;options=bold>DISABLED</>',
            'Front controller' => $frontController->isGuarded() ? '<fg=green;options=bold>GUARDED</>' : '<fg=red;options=bold>NOT GUARDED</>',
            'Max body size' => (string) Number::fileSize($guard->maxBytesAllowed()),
            'Allowed paths' => $guard->allowedPaths() === [] ? 'none' : implode(', ', $guard->allowedPaths()),
        ];
    }
}
