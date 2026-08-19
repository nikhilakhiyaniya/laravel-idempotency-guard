<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\IdempotencyGuard\Stores;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use NikhilAkhiyaniya\IdempotencyGuard\Contracts\IdempotencyStore;
use NikhilAkhiyaniya\IdempotencyGuard\IdempotencyResult;

final class CacheIdempotencyStore implements IdempotencyStore
{
    public function __construct(
        private readonly CacheRepository $cache,
        private readonly string $prefix = 'idempotency:'
    ) {
    }

    public function get(string $scopedKey): ?IdempotencyResult
    {
        $raw = $this->cache->get($this->prefix . $scopedKey);
        if (!is_array($raw)) {
            return null;
        }

        return new IdempotencyResult(
            replayed: true,
            statusCode: (int) ($raw['statusCode'] ?? 200),
            body: (string) ($raw['body'] ?? ''),
            headers: is_array($raw['headers'] ?? null) ? $raw['headers'] : [],
            payloadHash: (string) ($raw['payloadHash'] ?? ''),
        );
    }

    public function put(string $scopedKey, IdempotencyResult $result, int $ttlSeconds): void
    {
        $this->cache->put($this->prefix . $scopedKey, [
            'statusCode' => $result->statusCode,
            'body' => $result->body,
            'headers' => $result->headers,
            'payloadHash' => $result->payloadHash,
        ], $ttlSeconds);
    }

    public function acquireLock(string $scopedKey, int $lockSeconds): bool
    {
        return (bool) $this->cache->add($this->prefix . 'lock:' . $scopedKey, 1, $lockSeconds);
    }

    public function releaseLock(string $scopedKey): void
    {
        $this->cache->forget($this->prefix . 'lock:' . $scopedKey);
    }
}
