<?php

declare(strict_types=1);

namespace CodebarAg\LaravelJsonBodyGuard;

use CodebarAg\LaravelJsonBodyGuard\Commands\InstallCommand;
use CodebarAg\LaravelJsonBodyGuard\Support\FrontController;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\Number;
use Illuminate\Support\ServiceProvider;

/**
 * The guard itself runs before Laravel boots. The provider only publishes the config, registers the
 * install command and reports the guard's state in `php artisan about`.
 */
final class LaravelJsonBodyGuardServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(JsonBodyGuard::DEFAULT_CONFIG_FILE, 'json-body-guard');
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            JsonBodyGuard::DEFAULT_CONFIG_FILE => $this->app->configPath('json-body-guard.php'),
        ], 'json-body-guard-config');

        $this->commands([InstallCommand::class]);

        AboutCommand::add('JSON Body Guard', fn (): array => $this->about());
    }

    /**
     * @return array<string, string>
     */
    private function about(): array
    {
        $guard = JsonBodyGuard::fromConfigFile($this->app->configPath('json-body-guard.php'));
        $frontController = new FrontController($this->app->publicPath('index.php'));

        return [
            'Enabled' => $guard->isEnabled() ? '<fg=green;options=bold>ENABLED</>' : '<fg=yellow;options=bold>DISABLED</>',
            'Front controller' => $frontController->isGuarded() ? '<fg=green;options=bold>GUARDED</>' : '<fg=red;options=bold>NOT GUARDED</>',
            'Max body size' => (string) Number::fileSize($guard->maxBytesAllowed()),
            'Allowed paths' => $guard->allowedPaths() === [] ? 'none' : implode(', ', $guard->allowedPaths()),
        ];
    }
}
