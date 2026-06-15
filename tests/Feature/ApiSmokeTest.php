<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_endpoint_returns_featured_content(): void
    {
        $response = $this->getJson('/api/v1/home');

        $response->assertOk()
            ->assertJsonStructure([
                'hero',
                'featured_products',
                'new_arrivals',
                'categories',
            ]);
    }

    public function test_customer_can_register_and_open_cart(): void
    {
        $register = $this->postJson('/api/v1/auth/register', [
            'name' => 'Smoke Test',
            'email' => 'smoke@example.com',
            'phone' => '+855 10 123 456',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'device_name' => 'phpunit',
        ]);

        $register->assertCreated()->assertJsonStructure([
            'token',
            'user',
        ]);

        $token = $register->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonStructure([
                'data',
            ]);
    }

    public function test_seeded_admin_can_open_dashboard(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@logystore.test',
            'password' => 'password',
            'device_name' => 'phpunit',
        ]);

        $login->assertOk();

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'total_users',
                    'total_products',
                    'total_orders',
                    'total_revenue',
                    'recent_orders',
                ],
            ]);
    }
}
