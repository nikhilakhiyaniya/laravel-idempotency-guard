<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\IdempotencyGuard;

use InvalidArgumentException;
use NikhilAkhiyaniya\IdempotencyGuard\Contracts\IdempotencyStore;
use NikhilAkhiyaniya\IdempotencyGuard\Exceptions\IdempotencyConflictException;

final class IdempotencyManager
{
    public function __construct(
        private readonly IdempotencyStore $store,
        private readonly int $ttlSeconds = 86400,
        private readonly int $lockSeconds = 10,
    ) {
    }

    /**
     * @param callable(): array{statusCode: int, body: string, headers?: array<string, string>} $executor
     */
    public function resolveOrExecute(
        string $idempotencyKey,
        string $method,
        string $path,
        string $rawBody,
        callable $executor
    ): IdempotencyResult {
        $trimmedKey = trim($idempotencyKey);
        if ($trimmedKey === '') {
            throw new InvalidArgumentException('Idempotency key cannot be empty.');
        }

        $scopedKey = $this->buildScopedKey($trimmedKey, $method, $path);
        $payloadHash = hash('sha256', strtoupper($method) . '|' . $path . '|' . $rawBody);

        if (($existing = $this->store->get($scopedKey)) !== null) {
            if (!hash_equals($existing->payloadHash, $payloadHash)) {
                throw IdempotencyConflictException::payloadMismatch($trimmedKey);
            }

            return new IdempotencyResult(
                replayed: true,
                statusCode: $existing->statusCode,
                body: $existing->body,
                headers: $existing->headers,
                payloadHash: $existing->payloadHash,
            );
        }

        if (!$this->store->acquireLock($scopedKey, $this->lockSeconds)) {
            throw IdempotencyConflictException::requestInFlight($trimmedKey);
        }

        try {
            if (($rechecked = $this->store->get($scopedKey)) !== null) {
                if (!hash_equals($rechecked->payloadHash, $payloadHash)) {
                    throw IdempotencyConflictException::payloadMismatch($trimmedKey);
                }

                return new IdempotencyResult(
                    replayed: true,
                    statusCode: $rechecked->statusCode,
                    body: $rechecked->body,
                    headers: $rechecked->headers,
                    payloadHash: $rechecked->payloadHash,
                );
            }

            $response = $executor();
            $fresh = new IdempotencyResult(
                replayed: false,
                statusCode: (int) ($response['statusCode'] ?? 200),
                body: (string) ($response['body'] ?? ''),
                headers: $response['headers'] ?? [],
                payloadHash: $payloadHash,
            );

            $this->store->put($scopedKey, $fresh, $this->ttlSeconds);

            return $fresh;
        } finally {
            $this->store->releaseLock($scopedKey);
        }
    }

    private function buildScopedKey(string $key, string $method, string $path): string
    {
        return hash('sha256', strtoupper($method) . ':' . $path . ':' . $key);
    }
}
