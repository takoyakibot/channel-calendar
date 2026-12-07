<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_the_session_token(): void
    {
        $response = $this->getJson('/api/session');

        $response->assertOk()
            ->assertJson(['authenticated' => false]);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame(session()->token(), $response->json('csrf_token'));
    }

    public function test_signed_in_user_is_reported_as_authenticated(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/session')
            ->assertOk()
            ->assertJson(['authenticated' => true]);
    }
}
