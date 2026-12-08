# Laravel JSON Body Guard

[![Latest Version on Packagist](https://img.shields.io/packagist/v/codebar-ag/laravel-json-body-guard.svg?style=flat-square)](https://packagist.org/packages/codebar-ag/laravel-json-body-guard)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/codebar-ag/laravel-json-body-guard/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/codebar-ag/laravel-json-body-guard/actions?query=workflow%3Arun-tests+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/codebar-ag/laravel-json-body-guard.svg?style=flat-square)](https://packagist.org/packages/codebar-ag/laravel-json-body-guard)
[![License](https://img.shields.io/packagist/l/codebar-ag/laravel-json-body-guard.svg?style=flat-square)](LICENSE.md)

Rejects JSON request bodies before Laravel decodes them, except on allow-listed paths, to stop hash-collision
denial of service (HashDoS).

## Why

PHP's string hash is not seeded, so a JSON body with a few thousand colliding keys makes `json_decode()`
quadratic. On PHP 8.5, half a megabyte of colliding keys takes several hundred times longer to decode than the
same amount of ordinary keys. A handful of such requests per minute keeps every PHP-FPM worker busy.
`max_input_vars` only limits form and query parameters, never JSON.

Laravel cannot stop this with a middleware. `Request::capture()` in `public/index.php` decodes a JSON body while
it builds the request, before routing and before any middleware runs, whatever the route. The package therefore
checks the request in `public/index.php`, before Laravel boots. A request without a JSON body costs one header
lookup. The guard reads nothing from the body unless `Content-Length` is missing, and then at most the
configured limit.

## Installation

```bash
composer require codebar-ag/laravel-json-body-guard
php artisan json-body-guard:install
```

The install command publishes `config/json-body-guard.php` and adds the guard to `public/index.php`, right
after the Composer autoloader:

```php
use CodebarAg\LaravelJsonBodyGuard\JsonBodyGuard;

// ...

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Reject JSON bodies on paths that do not accept them, before Laravel decodes them...
JsonBodyGuard::fromConfigFile(__DIR__.'/../config/json-body-guard.php')->guard();

// Bootstrap Laravel and handle the request...
```

If your `public/index.php` has no standard autoloader line, the command prints these lines for you to add by
hand. Run it again at any time: it never adds the guard twice, and `--force` overwrites a published config.

## Configuration

```php
// config/json-body-guard.php
return [
    'enabled' => true,

    'max_bytes' => 64 * 1024,

    'allow' => [
        '/webhooks/*',
        '/api/graphql',
    ],
];
```

By default, JSON is rejected on every path. List each path that accepts JSON, such as webhooks, API routes
and Livewire or Inertia endpoints that post JSON.

The file is read before Laravel boots, so it must return a plain array: `env()`, `config()` and other helpers
are not available yet. If the file has not been published, the package defaults apply. Laravel also merges
the file into its config, so `config('json-body-guard.allow')` works as usual once the app has booted.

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
JsonBodyGuard::allow('/webhooks/*', '/api/graphql')->maxBytes(128 * 1024)->guard();

JsonBodyGuard::denyAll()->guard();
```

`inspect(array $server)` returns a `Rejection` (with `reason`, `path`, `status()` and `message()`) or `null`,
and never sends output. `guard()` calls it, sends a plain-text response and ends the request.

## Limitations

- The guard protects PHP-FPM and `php artisan serve`, where every request passes through `public/index.php`.
  Octane and FrankenPHP worker mode build the request elsewhere, so the guard does not run there.
- Form and multipart bodies are not inspected: `max_input_vars` already limits those.
- Rejections happen before Laravel boots, so they appear in the web server's access log, not in the Laravel log.

## Requirements

| Package | Version |
|---|---|
| PHP | 8.3, 8.4, 8.5 |
| Laravel | 13 |

## Testing

```bash
composer test
```

## Credits

- [Roland Brand](https://www.linkedin.com/in/roland-brand-95a28b108/) (rolandbrand11@gmail.com), who demonstrated the attack against our site and prompted this package
- [All contributors](https://github.com/codebar-ag/laravel-json-body-guard/contributors)

## Changelog

See [CHANGELOG](CHANGELOG.md).

## License

The MIT License (MIT). See [LICENSE](LICENSE.md).
