<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\IdempotencyGuard\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use NikhilAkhiyaniya\IdempotencyGuard\Exceptions\IdempotencyConflictException;
use NikhilAkhiyaniya\IdempotencyGuard\IdempotencyManager;
use Symfony\Component\HttpFoundation\Response;

class EnforceIdempotency
{
    public function __construct(
        private readonly IdempotencyManager $manager,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $methods = config('idempotency.methods', ['POST', 'PUT', 'PATCH']);
        if (!in_array(strtoupper($request->method()), $methods, true)) {
            return $next($request);
        }

        $headerName = (string) config('idempotency.header', 'Idempotency-Key');
        $key = (string) $request->header($headerName, '');
        if ($key === '') {
            return $next($request);
        }

        try {
            $result = $this->manager->resolveOrExecute(
                $key,
                $request->method(),
                $request->path(),
                (string) $request->getContent(),
                function () use ($next, $request): array {
                    /** @var Response $response */
                    $response = $next($request);

                    return [
                        'statusCode' => $response->getStatusCode(),
                        'body' => (string) $response->getContent(),
                        'headers' => ['Content-Type' => (string) $response->headers->get('Content-Type', 'application/json')],
                    ];
                }
            );
        } catch (IdempotencyConflictException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        $httpResponse = response($result->body, $result->statusCode, $result->headers);
        $httpResponse->headers->set('X-Idempotent-Replayed', $result->replayed ? 'true' : 'false');

        return $httpResponse;
    }
}
