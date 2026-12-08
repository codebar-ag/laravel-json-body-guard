<img src="https://banners.beyondco.de/Laravel%20JSON%20Body%20Guard.png?theme=light&packageManager=composer+require&packageName=codebar-ag%2Flaravel-json-body-guard&pattern=circuitBoard&style=style_1&description=Stop+JSON+hash-collision+attacks+before+Laravel+decodes+the+body&md=1&showWatermark=0&fontSize=175px&images=shield-check">

[![Latest Version on Packagist](https://img.shields.io/packagist/v/codebar-ag/laravel-json-body-guard.svg?style=flat-square)](https://packagist.org/packages/codebar-ag/laravel-json-body-guard)
[![Total Downloads](https://img.shields.io/packagist/dt/codebar-ag/laravel-json-body-guard.svg?style=flat-square)](https://packagist.org/packages/codebar-ag/laravel-json-body-guard)
[![GitHub-Tests](https://github.com/codebar-ag/laravel-json-body-guard/actions/workflows/run-tests.yml/badge.svg?branch=main)](https://github.com/codebar-ag/laravel-json-body-guard/actions/workflows/run-tests.yml)
[![GitHub Code Style](https://github.com/codebar-ag/laravel-json-body-guard/actions/workflows/fix-php-code-style-issues.yml/badge.svg?branch=main)](https://github.com/codebar-ag/laravel-json-body-guard/actions/workflows/fix-php-code-style-issues.yml)
[![PHPStan](https://github.com/codebar-ag/laravel-json-body-guard/actions/workflows/phpstan.yml/badge.svg)](https://github.com/codebar-ag/laravel-json-body-guard/actions/workflows/phpstan.yml)

Rejects JSON request bodies before Laravel decodes them, except on allow-listed paths, to stop hash-collision
denial of service (HashDoS).

> A middleware cannot protect you here: Laravel decodes a JSON body while it captures the request, before
> routing and before any middleware runs. This package checks the request in `public/index.php` instead.

---

## Table of contents

- [Highlights](#highlights)
- [Why](#why)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Rules](#rules)
- [Using the guard directly](#using-the-guard-directly)
- [Limitations](#limitations)
- [Testing](#testing)
- [Credits](#credits)
- [License](#license)

## Highlights

- **Runs before Laravel boots**: one header lookup per request, no container, no config repository.
- **Allow list**: JSON only reaches the paths that expect it, such as webhooks and API routes.
- **Size limit**: oversized JSON bodies are rejected with `413`, chunked uploads included.
- **One command to install**: `php artisan json-body-guard:install` publishes the config and patches `public/index.php`.
- **Visible state**: `php artisan about` shows whether the guard is enabled and registered.

## Why

PHP's string hash is not seeded, so a JSON body with a few thousand colliding keys makes `json_decode()`
quadratic. On PHP 8.5 and 8.6, half a megabyte of colliding keys takes a couple of hundred times longer to
decode than the same amount of ordinary keys. A handful of such requests per minute keeps every PHP-FPM worker
busy. `max_input_vars` only limits form and query parameters, never JSON.

`Request::capture()` in `public/index.php` decodes a JSON body eagerly, whatever the route. The guard therefore
runs right before it. A request without a JSON body is never read; for a JSON body the guard reads at most the
configured limit, and only when `Content-Length` is missing.

## Requirements

| Package | PHP | Laravel |
|---|---|---|
| v14.0.1 and later | ^8.5 (8.5, 8.6 and later) | 13 |
| v14.0.0 | 8.3, 8.4, 8.5, 8.6 | 13 |

## Installation

```bash
composer require codebar-ag/laravel-json-body-guard
php artisan json-body-guard:install
```

The install command publishes `config/laravel-json-body-guard.php` and adds the guard to `public/index.php`,
right after the Composer autoloader:

```php
use CodebarAg\JsonBodyGuard\JsonBodyGuard;

// ...

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Reject JSON bodies on paths that do not accept them, before Laravel decodes them...
JsonBodyGuard::fromConfigFile(__DIR__.'/../config/laravel-json-body-guard.php')->guard();

// Bootstrap Laravel and handle the request...
```

If your `public/index.php` has no standard autoloader line, the command prints these lines for you to add by
hand. Running it again never adds the guard twice; `--force` overwrites a published config.

To publish only the config file:

```bash
php artisan vendor:publish --tag=json-body-guard-config
```

## Configuration

```php
// config/laravel-json-body-guard.php
return [
    'enabled' => true,

    'max_bytes' => 64 * 1024,

    'allow' => [
        '/webhooks/*',
        '/api/graphql',
    ],
];
```

By default, JSON is rejected on every path. List each path that accepts JSON: webhooks, API routes, and
Livewire or Inertia endpoints that post JSON.

The file is read before Laravel boots, so it must return a plain array: `env()`, `config()` and other helpers
are not available yet. Without a published file, the package defaults apply. Once the app has booted, the same
values are available as `config('laravel-json-body-guard.allow')`.

Check the current state with `php artisan about`:

```
  Json Body Guard .......................................................
  Enabled .......................................................... ENABLED
  Front controller ................................................. GUARDED
  Max body size ...................................................... 64 KB
  Allowed paths ........................................ /webhooks/*, /api/graphql
```

## Rules

| Request | Result |
|---|---|
| No JSON content type (forms, multipart, GET) | passes, nothing is read |
| JSON content type with an empty body | passes |
| JSON body on a path outside the allow list | `415 Unsupported Media Type` |
| JSON body on an allowed path, larger than `max_bytes` | `413 Payload Too Large` |
| JSON body on an allowed path, within `max_bytes` | passes |
| `enabled` set to `false` | everything passes |

A content type counts as JSON when it contains `/json` or `+json`, the same rule as Laravel's
`Request::isJson()`. The body size comes from `Content-Length`. When that header is missing (chunked uploads),
the guard reads at most `max_bytes` plus one byte from `php://input`.

Patterns match the URL path without the query string. A `*` matches any characters, including slashes, so
`/webhooks/*` covers `/webhooks/postmark` and `/webhooks/stripe/events`, but not `/webhooks` itself. Leading
and trailing slashes are ignored.

## Using the guard directly

The guard has no framework dependency, so it can also be configured in code:

```php
use CodebarAg\JsonBodyGuard\JsonBodyGuard;

JsonBodyGuard::allow('/webhooks/*', '/api/graphql')->maxBytes(128 * 1024)->guard();

JsonBodyGuard::denyAll()->guard();
```

`inspect(array $server)` returns a `CodebarAg\JsonBodyGuard\Data\Rejection` (with `reason`, `path`, `status()`
and `message()`) or `null`, and never sends output. `guard()` calls it, sends a plain-text response and ends
the request.

## Limitations

- The guard protects PHP-FPM and `php artisan serve`, where every request passes through `public/index.php`.
  Octane and FrankenPHP worker mode build the request elsewhere, so the guard does not run there.
- Form and multipart bodies are not inspected: `max_input_vars` already limits those.
- Rejections happen before Laravel boots, so they appear in the web server's access log, not in the Laravel log.

## Testing

```bash
composer test          # Pest, the CI gate
composer analyse       # PHPStan
composer format        # Pint
```

## Credits

- [Sebastian Bürgin-Fix](https://github.com/StanBarrows)
- [codebar Solutions AG](https://www.codebar.ch)
- [Roland Brand](https://www.linkedin.com/in/roland-brand-95a28b108/), who demonstrated the attack against our site and prompted this package
- [All Contributors](../../contributors)

## License

The MIT License (MIT). See [License File](LICENSE.md) for more information.
