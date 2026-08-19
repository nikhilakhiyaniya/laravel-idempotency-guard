<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\IdempotencyGuard\Stores;

use NikhilAkhiyaniya\IdempotencyGuard\Contracts\IdempotencyStore;
use NikhilAkhiyaniya\IdempotencyGuard\IdempotencyResult;

final class InMemoryIdempotencyStore implements IdempotencyStore
{
    /** @var array<string, array{result: IdempotencyResult, expiresAt: int}> */
    private array $entries = [];

    /** @var array<string, int> */
    private array $locks = [];

    public function get(string $scopedKey): ?IdempotencyResult
    {
        if (!isset($this->entries[$scopedKey])) {
            return null;
        }

        if ($this->entries[$scopedKey]['expiresAt'] < time()) {
            unset($this->entries[$scopedKey]);
            return null;
        }

        return $this->entries[$scopedKey]['result'];
    }

    public function put(string $scopedKey, IdempotencyResult $result, int $ttlSeconds): void
    {
        $this->entries[$scopedKey] = [
            'result' => $result,
            'expiresAt' => time() + $ttlSeconds,
        ];
    }

    public function acquireLock(string $scopedKey, int $lockSeconds): bool
    {
        $now = time();
        if (isset($this->locks[$scopedKey]) && $this->locks[$scopedKey] >= $now) {
            return false;
        }

        $this->locks[$scopedKey] = $now + $lockSeconds;
        return true;
    }

    public function releaseLock(string $scopedKey): void
    {
        unset($this->locks[$scopedKey]);
    }
}
