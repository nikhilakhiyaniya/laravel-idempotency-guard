# Laravel Idempotency Guard

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777BB4.svg)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-10.x%20%7C%2011.x%20%7C%2012.x-FF2D20.svg)](https://laravel.com/)

Prevent duplicate mutations, double charges, and race conditions in Laravel APIs using atomic locks and deterministic SHA-256 payload fingerprinting.

## Key Architectural Highlights

- **Atomic Concurrency Lock:** Prevents parallel in-flight requests with the same `Idempotency-Key` from executing twice.
- **SHA-256 Payload Fingerprinting:** Detects accidental key reuse with mismatched request bodies (`409 Conflict`).
- **Zero-Overhead Response Replay:** Returns the exact original status code, headers, and body with `X-Idempotent-Replayed: true`.
- **Pluggable Stores:** Ships with a Laravel Cache/Redis adapter and an in-memory store for fast unit testing.

## Architecture & Lifecycle Workflow

```mermaid
flowchart LR
    A["Incoming POST/PUT/PATCH"] --> B{"Idempotency-Key
present?"}
    B -- No --> C["Execute Controller"]
    B -- Yes --> D{"Cached Result?"}
    D -- Yes --> E{"Payload Hash
Matches?"}
    E -- Yes --> F["Replay Stored Response"]
    E -- No --> G["409 Conflict"]
    D -- No --> H{"Acquire Atomic
Lock?"}
    H -- No --> I["409 In-Flight"]
    H -- Yes --> J["Execute & Persist"] --> K["Release Lock"]
```

## Installation & Setup

```bash
composer require nikhilakhiyaniya/laravel-idempotency-guard
```

Publish the package configuration:

```bash
php artisan vendor:publish --tag="idempotency-config"
```

## Quick Start

```php
use NikhilAkhiyaniya\IdempotencyGuard\IdempotencyManager;

$result = app(IdempotencyManager::class)->resolveOrExecute(
    idempotencyKey: $request->header('Idempotency-Key'),
    method: $request->method(),
    path: $request->path(),
    rawBody: (string) $request->getContent(),
    executor: fn () => [
        'statusCode' => 201,
        'body' => json_encode(['status' => 'charged']),
    ]
);
```

## Testing

```bash
composer test
```

## Security & Contributing

If you discover a security vulnerability, please email `nikhilakhiyaniya@gmail.com` instead of using the public issue tracker. Pull requests with unit tests are welcome.

## License

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.
