<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthController extends Controller
{
    /**
     * Return the application health status.
     */
    public function __invoke(): JsonResponse
    {
        $checks = [
            'app' => 'ok',
            'database' => $this->databaseStatus(),
            'storage' => $this->storageStatus(),
        ];

        $status = $this->resolveOverallStatus($checks);
        $payload = [
            'status' => $status,
            'checks' => $checks,
            'timestamp' => now()->toIso8601String(),
        ];

        $this->logHealthResult($status, $payload);

        return response()->json($payload, $status === 'ok' ? 200 : 503);
    }

    /**
     * @param  array<string, string>  $checks
     */
    private function resolveOverallStatus(array $checks): string
    {
        $failedChecks = array_filter(
            $checks,
            fn (string $status): bool => $status !== 'ok',
        );

        if ($failedChecks === []) {
            return 'ok';
        }

        if (isset($failedChecks['database'])) {
            return 'error';
        }

        return 'degraded';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function logHealthResult(string $status, array $payload): void
    {
        $context = [
            'event' => 'health.check',
            'status' => $status,
            'checks' => $payload['checks'],
            'student' => 'Ali Emre ÇOBAN',
            'student_id' => '20222022408',
        ];

        match ($status) {
            'ok' => Log::info('Application health check passed.', $context),
            'degraded' => Log::warning('Application health check degraded.', $context),
            default => Log::error('Application health check failed.', $context),
        };
    }

    private function databaseStatus(): string
    {
        try {
            DB::connection()->getPdo();
            DB::select('select 1');

            return 'ok';
        } catch (Throwable $exception) {
            Log::error('Database health check failed.', [
                'event' => 'health.database',
                'exception' => $exception->getMessage(),
            ]);

            return 'error';
        }
    }

    private function storageStatus(): string
    {
        $path = storage_path('logs');

        if (! is_dir($path) || ! is_writable($path)) {
            Log::warning('Storage health check failed.', [
                'event' => 'health.storage',
                'path' => $path,
                'writable' => is_dir($path) ? is_writable($path) : false,
            ]);

            return 'error';
        }

        return 'ok';
    }
}
