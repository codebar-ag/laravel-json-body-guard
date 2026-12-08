<?php

declare(strict_types=1);

namespace CodebarAg\LaravelJsonBodyGuard\Commands;

use CodebarAg\LaravelJsonBodyGuard\Support\FrontController;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'json-body-guard:install')]
final class InstallCommand extends Command
{
    protected $signature = 'json-body-guard:install
                            {--force : Overwrite the config file if it has already been published}';

    protected $description = 'Publish the JSON Body Guard config and add the guard to public/index.php';

    public function handle(): int
    {
        $this->callSilently('vendor:publish', [
            '--tag' => 'json-body-guard-config',
            '--force' => (bool) $this->option('force'),
        ]);

        $this->components->info('Config file published to [config/json-body-guard.php].');

        $frontController = new FrontController($this->laravel->publicPath('index.php'));

        if ($frontController->isGuarded()) {
            $this->components->info('The guard is already registered in [public/index.php].');

            return self::SUCCESS;
        }

        if ($frontController->install()) {
            $this->components->info('The guard was added to [public/index.php].');

            return self::SUCCESS;
        }

        $this->components->warn('Could not find the Composer autoloader in [public/index.php]. Add these lines right after it:');
        $this->newLine();
        $this->line(FrontController::IMPORT);
        $this->newLine();
        $this->line(FrontController::GUARD);
        $this->newLine();

        return self::FAILURE;
    }
}
