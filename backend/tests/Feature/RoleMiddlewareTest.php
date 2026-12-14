<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['auth:sanctum', 'role:admin'])
            ->get('/api/v1/testing/admin-only', fn () => ['allowed' => true]);
    }

    public function test_an_admin_can_access_admin_routes(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/v1/testing/admin-only')
            ->assertOk()
            ->assertJson(['allowed' => true]);
    }

    public function test_a_regular_user_is_forbidden_from_admin_routes(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/testing/admin-only')->assertForbidden();
    }

    public function test_a_guest_is_rejected_before_role_checks(): void
    {
        $this->getJson('/api/v1/testing/admin-only')->assertUnauthorized();
    }
}
