# Changelog

All notable changes to `laravel-json-body-guard` will be documented in this file.

## Unreleased

- Initial release as `codebar-ag/laravel-json-body-guard`, namespace `CodebarAg\LaravelJsonBodyGuard`.
- `JsonBodyGuard` with `fromConfigFile()`, `fromConfig()`, `allow()`, `denyAll()`, `maxBytes()`, `enable()`, `inspect()` and `guard()`; runs in `public/index.php` before Laravel boots.
- `fromConfigFile()` falls back to the package defaults when the config file has not been published.
- `php artisan json-body-guard:install` publishes the config and adds the guard to `public/index.php`.
- `php artisan about` shows whether the guard is enabled and registered, the size limit and the allowed paths.
- Requires Laravel 13 and PHP 8.3 to 8.5.
