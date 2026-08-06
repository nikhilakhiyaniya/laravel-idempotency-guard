<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\IdempotencyGuard\Contracts;

use NikhilAkhiyaniya\IdempotencyGuard\IdempotencyResult;

interface IdempotencyStore
{
    public function get(string $scopedKey): ?IdempotencyResult;

    public function put(string $scopedKey, IdempotencyResult $result, int $ttlSeconds): void;

    public function acquireLock(string $scopedKey, int $lockSeconds): bool;

    public function releaseLock(string $scopedKey): void;
}
