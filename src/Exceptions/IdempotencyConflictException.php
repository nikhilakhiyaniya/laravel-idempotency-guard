<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\IdempotencyGuard\Exceptions;

use RuntimeException;

class IdempotencyConflictException extends RuntimeException
{
    public static function payloadMismatch(string $key): self
    {
        return new self("Idempotency key [{$key}] was already used with a different request payload.");
    }

    public static function requestInFlight(string $key): self
    {
        return new self("A request with idempotency key [{$key}] is currently in progress.");
    }
}
