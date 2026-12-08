# Changelog

All notable changes to `laravel-json-body-guard` will be documented in this file.

## v14.0.1 - 2026-12-08

### Changed
- PHP 8.3 and 8.4 are no longer supported; PHP 8.5 is required.
- PHP 8.6 and later are supported (`require.php` `^8.5`).

## v14.0.0 - 2026-12-08

### Added
- `JsonBodyGuard`: rejects JSON bodies outside an allow list (`415`) and above a size limit (`413`) in
  `public/index.php`, before Laravel decodes them. `fromConfigFile()`, `fromConfig()`, `allow()`, `denyAll()`,
  `maxBytes()`, `enable()`, `inspect()` and `guard()`.
- Config file `config/laravel-json-body-guard.php`; the package defaults apply until it is published.
- `php artisan json-body-guard:install` publishes the config and adds the guard to `public/index.php`.
- `php artisan about` section showing whether the guard is enabled and registered, the size limit and the
  allowed paths.
- Support for PHP 8.3, 8.4, 8.5 and 8.6 on Laravel 13.
