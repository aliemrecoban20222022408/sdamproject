<?php

namespace Tests\Feature;

use App\Metrics\PrometheusRegistry;
use Prometheus\RenderTextFormat;
use Tests\TestCase;

class MetricsEndpointTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $databasePath = storage_path('app/prometheus.sqlite');

        if (file_exists($databasePath)) {
            unlink($databasePath);
        }

        $this->app->forgetInstance(PrometheusRegistry::class);
    }

    public function test_metrics_endpoint_returns_prometheus_text_format(): void
    {
        $response = $this->get(route('metrics'));

        $response->assertOk();
        $this->assertStringContainsString(
            RenderTextFormat::MIME_TYPE,
            (string) $response->headers->get('Content-Type'),
        );
        $response->assertSee('# HELP', false);
        $response->assertSee('# TYPE', false);
    }

    public function test_http_requests_are_recorded_in_metrics(): void
    {
        $this->getJson(route('health'))->assertOk();

        $response = $this->get(route('metrics'));

        $response->assertOk();
        $response->assertSee('http_requests_total', false);
        $response->assertSee('http_request_duration_seconds', false);
        $response->assertSee('route="/health"', false);
        $response->assertSee('status="200"', false);
    }

    public function test_metrics_endpoint_does_not_record_itself(): void
    {
        $this->get(route('metrics'))->assertOk();
        $this->get(route('metrics'))->assertOk();

        $response = $this->get(route('metrics'));

        $response->assertOk();
        $response->assertDontSee('route="/metrics"', false);
    }
}
