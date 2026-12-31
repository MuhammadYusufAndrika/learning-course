<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\Enums\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->withRole(RoleCode::Student)->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_the_dashboard_needs_a_learning_role()
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertForbidden();
    }
}
