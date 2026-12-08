<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_application_status(): void
    {
        $response = $this->getJson(route('health'));

        $response->assertOk();
        $response->assertJsonPath('status', 'ok');
        $response->assertJsonPath('checks.app', 'ok');
        $response->assertJsonPath('checks.database', 'ok');
        $response->assertJsonPath('checks.storage', 'ok');
        $response->assertJsonStructure([
            'status',
            'checks' => ['app', 'database', 'storage'],
            'timestamp',
        ]);
    }
}
