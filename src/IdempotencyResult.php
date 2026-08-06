<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\IdempotencyGuard;

final class IdempotencyResult
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly bool $replayed,
        public readonly int $statusCode,
        public readonly string $body,
        public readonly array $headers,
        public readonly string $payloadHash,
    ) {
    }
}
