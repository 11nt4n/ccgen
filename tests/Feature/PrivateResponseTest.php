<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivateResponseTest extends TestCase
{
    public function test_login_response_prevents_sensitive_page_storage(): void
    {
        $response = $this->get('/login');
        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
    }
}
