<?php

namespace App\Http\Middleware;

use App\Metrics\PrometheusRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RecordHttpMetrics
{
    public function __construct(private PrometheusRegistry $prometheus) {}

    /**
     * Record request count and duration metrics for the response.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->shouldSkip($request)) {
            return $next($request);
        }

        $startedAt = hrtime(true);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $this->record($request, 500, $startedAt);

            throw $exception;
        }

        $this->record($request, $response->getStatusCode(), $startedAt);

        return $response;
    }

    private function shouldSkip(Request $request): bool
    {
        return $request->is('metrics');
    }

    private function record(Request $request, int $status, int $startedAt): void
    {
        $durationSeconds = (hrtime(true) - $startedAt) / 1e9;

        $this->prometheus->recordHttpRequest(
            $request->method(),
            $this->resolveRouteLabel($request),
            $status,
            $durationSeconds,
        );
    }

    private function resolveRouteLabel(Request $request): string
    {
        $route = $request->route();

        if ($route === null) {
            return 'unmatched';
        }

        $uri = $route->uri();

        return $uri === '/' ? '/' : '/'.$uri;
    }
}
