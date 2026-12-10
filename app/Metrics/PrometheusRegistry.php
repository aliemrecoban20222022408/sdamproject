<?php

namespace App\Metrics;

use PDO;
use Prometheus\CollectorRegistry;
use Prometheus\Histogram;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\PDO as PrometheusPdoStorage;

class PrometheusRegistry
{
    private const NAMESPACE = 'http';

    private CollectorRegistry $registry;

    public function __construct()
    {
        $this->registry = new CollectorRegistry(
            new PrometheusPdoStorage($this->createSqliteConnection()),
        );
    }

    public function registry(): CollectorRegistry
    {
        return $this->registry;
    }

    public function render(): string
    {
        $renderer = new RenderTextFormat;

        return $renderer->render($this->registry->getMetricFamilySamples());
    }

    public function recordHttpRequest(string $method, string $route, int $status, float $durationSeconds): void
    {
        $labels = [
            strtoupper($method),
            $route,
            (string) $status,
        ];

        $this->registry
            ->getOrRegisterCounter(
                self::NAMESPACE,
                'requests_total',
                'Total number of HTTP requests.',
                ['method', 'route', 'status'],
            )
            ->inc($labels);

        $this->registry
            ->getOrRegisterHistogram(
                self::NAMESPACE,
                'request_duration_seconds',
                'HTTP request duration in seconds.',
                ['method', 'route', 'status'],
                Histogram::getDefaultBuckets(),
            )
            ->observe($durationSeconds, $labels);
    }

    private function createSqliteConnection(): PDO
    {
        $databasePath = storage_path('app/prometheus.sqlite');
        $directory = dirname($databasePath);

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        if (! file_exists($databasePath)) {
            touch($databasePath);
        }

        $pdo = new PDO('sqlite:'.$databasePath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        return $pdo;
    }
}
