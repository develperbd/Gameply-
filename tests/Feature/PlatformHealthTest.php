<?php

namespace Tests\Feature;

use Tests\TestCase;

class PlatformHealthTest extends TestCase
{
    public function test_home_endpoint_reports_the_platform_foundation(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertJsonPath('name', 'Gameply')
            ->assertJsonPath('status', 'foundation');
    }

    public function test_api_health_endpoint_is_available(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('service', 'gameply-api');
    }
}
