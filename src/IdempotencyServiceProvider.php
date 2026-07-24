<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\IdempotencyGuard;

use Illuminate\Support\ServiceProvider;
use NikhilAkhiyaniya\IdempotencyGuard\Contracts\IdempotencyStore;
use NikhilAkhiyaniya\IdempotencyGuard\Stores\CacheIdempotencyStore;

class IdempotencyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/idempotency.php', 'idempotency');

        $this->app->singleton(IdempotencyStore::class, function ($app) {
            return new CacheIdempotencyStore(
                $app['cache']->store(),
                (string) $app['config']->get('idempotency.cache_prefix', 'idempotency:')
            );
        });

        $this->app->singleton(IdempotencyManager::class, function ($app) {
            return new IdempotencyManager(
                $app->make(IdempotencyStore::class),
                (int) $app['config']->get('idempotency.ttl_seconds', 86400),
                (int) $app['config']->get('idempotency.lock_seconds', 10)
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/idempotency.php' => $this->app->configPath('idempotency.php'),
            ], 'idempotency-config');
        }
    }
}
