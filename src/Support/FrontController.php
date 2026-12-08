<?php

declare(strict_types=1);

namespace CodebarAg\LaravelJsonBodyGuard\Support;

/**
 * Reads and patches the application's public/index.php, where the guard has to run.
 */
final readonly class FrontController
{
    public const string IMPORT = 'use CodebarAg\LaravelJsonBodyGuard\JsonBodyGuard;';

    public const string GUARD = <<<'PHP'
        // Reject JSON bodies on paths that do not accept them, before Laravel decodes them...
        JsonBodyGuard::fromConfigFile(__DIR__.'/../config/json-body-guard.php')->guard();
        PHP;

    private const string AUTOLOADER = '/^require\s[^;]*autoload\.php\'\s*;[ \t]*$/m';

    public function __construct(
        private string $path,
    ) {}

    public function path(): string
    {
        return $this->path;
    }

    public function exists(): bool
    {
        return is_file($this->path);
    }

    public function isGuarded(): bool
    {
        return $this->exists() && str_contains($this->contents(), 'JsonBodyGuard::');
    }

    /**
     * Add the guard right after the Composer autoloader. Returns false when there is no autoloader line to anchor on.
     */
    public function install(): bool
    {
        if ($this->isGuarded()) {
            return true;
        }

        if (! $this->exists()) {
            return false;
        }

        $contents = $this->contents();

        if (preg_match(self::AUTOLOADER, $contents, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return false;
        }

        $end = $match[0][1] + strlen($match[0][0]);
        $contents = substr($contents, 0, $end)."\n\n".self::GUARD.substr($contents, $end);

        file_put_contents($this->path, $this->addImport($contents));

        return true;
    }

    private function addImport(string $contents): string
    {
        if (preg_match('/^use\s/m', $contents, $match, PREG_OFFSET_CAPTURE) === 1) {
            return substr_replace($contents, self::IMPORT."\n", $match[0][1], 0);
        }

        return (string) preg_replace('/^<\?php\s*\n/', "<?php\n\n".self::IMPORT."\n\n", $contents, 1);
    }

    private function contents(): string
    {
        return (string) file_get_contents($this->path);
    }
}
