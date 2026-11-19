<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiExceptionRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_api_route_returns_json_without_accept_header(): void
    {
        $response = $this->get('/api/v1/unknown-endpoint', ['Accept' => 'text/html']);

        $response->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message']);
    }

    public function test_unauthenticated_api_request_returns_json_without_accept_header(): void
    {
        $response = $this->get('/api/v1/me', ['Accept' => 'text/html']);

        $response->assertUnauthorized()
            ->assertJsonStructure(['message']);
    }

    public function test_unknown_web_route_still_renders_html(): void
    {
        $response = $this->get('/unknown-page', ['Accept' => 'text/html']);

        $response->assertNotFound();
        $this->assertStringContainsString('text/html', (string) $response->headers->get('Content-Type'));
    }
}
