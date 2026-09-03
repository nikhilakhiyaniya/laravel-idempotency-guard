<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\IdempotencyGuard\Tests\Unit;

use InvalidArgumentException;
use NikhilAkhiyaniya\IdempotencyGuard\Exceptions\IdempotencyConflictException;
use NikhilAkhiyaniya\IdempotencyGuard\IdempotencyManager;
use NikhilAkhiyaniya\IdempotencyGuard\Stores\InMemoryIdempotencyStore;
use PHPUnit\Framework\TestCase;

class IdempotencyManagerTest extends TestCase
{
    public function test_executes_once_and_replays_identical_requests(): void
    {
        $manager = new IdempotencyManager(new InMemoryIdempotencyStore());
        $executions = 0;

        $first = $manager->resolveOrExecute('order-101', 'POST', '/api/charges', '{"amount":500}', function () use (&$executions) {
            $executions++;
            return ['statusCode' => 201, 'body' => '{"id":"chg_1"}'];
        });

        $second = $manager->resolveOrExecute('order-101', 'POST', '/api/charges', '{"amount":500}', function () use (&$executions) {
            $executions++;
            return ['statusCode' => 201, 'body' => '{"id":"chg_2"}'];
        });

        $this->assertFalse($first->replayed);
        $this->assertTrue($second->replayed);
        $this->assertSame(1, $executions);
        $this->assertSame('{"id":"chg_1"}', $second->body);
    }

    public function test_throws_conflict_when_payload_differs_for_same_key(): void
    {
        $manager = new IdempotencyManager(new InMemoryIdempotencyStore());

        $manager->resolveOrExecute('order-102', 'POST', '/api/charges', '{"amount":500}', fn () => [
            'statusCode' => 201,
            'body' => '{"ok":true}',
        ]);

        $this->expectException(IdempotencyConflictException::class);
        $manager->resolveOrExecute('order-102', 'POST', '/api/charges', '{"amount":999}', fn () => [
            'statusCode' => 201,
            'body' => '{"ok":true}',
        ]);
    }

    public function test_rejects_empty_idempotency_key(): void
    {
        $manager = new IdempotencyManager(new InMemoryIdempotencyStore());

        $this->expectException(InvalidArgumentException::class);
        $manager->resolveOrExecute('   ', 'POST', '/api/charges', '{}', fn () => [
            'statusCode' => 200,
            'body' => '{}',
        ]);
    }
}
