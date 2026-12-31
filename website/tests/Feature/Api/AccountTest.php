<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Modules\Identity\Enums\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->withRole(RoleCode::Student)->create();
    }

    public function test_the_profile_can_be_changed_in_parts(): void
    {
        $this->patchJson('/api/v1/profile', ['name' => 'X'])->assertUnauthorized();
        Sanctum::actingAs($this->user);
        $this->getJson('/api/v1/auth/me')->assertJsonPath('data.learning_goal', null)->assertJsonPath('data.daily_goal_minutes', 15);
        $this->patchJson('/api/v1/profile', ['learning_goal' => 'work', 'daily_goal_minutes' => 30])->assertOk()
            ->assertJsonPath('data.learning_goal', 'work')->assertJsonPath('data.daily_goal_minutes', 30)->assertJsonPath('data.name', $this->user->name);
        $this->patchJson('/api/v1/profile', ['name' => 'Budi', 'locale' => 'en', 'timezone' => 'Europe/Berlin'])->assertOk()
            ->assertJson(['data' => ['name' => 'Budi', 'locale' => 'en', 'timezone' => 'Europe/Berlin', 'learning_goal' => 'work']]);
        $this->getJson('/api/v1/learning/progress')->assertOk();

        // Email dan status tidak bisa diubah lewat sini.
        $email = $this->user->email;
        $this->patchJson('/api/v1/profile', ['email' => 'new@example.test', 'status' => 'suspended'])->assertOk()->assertJsonPath('data.email', $email);

        foreach ([['name' => ''], ['locale' => 'de'], ['timezone' => 'Mars'], ['learning_goal' => 'other'], ['daily_goal_minutes' => 1]] as $wrong) {
            $this->patchJson('/api/v1/profile', $wrong)->assertUnprocessable();
        }
    }

    public function test_the_account_can_be_deleted_with_the_password(): void
    {
        $token = $this->postJson('/api/v1/auth/login', ['email' => $this->user->email, 'password' => 'password', 'device_name' => 'Pixel', 'platform' => 'android'])->json('data.access_token');
        $headers = ['Authorization' => "Bearer $token"];
        $this->deleteJson('/api/v1/account', ['password' => 'wrong'], $headers)->assertUnprocessable();
        $this->assertNotSoftDeleted($this->user);
        $this->deleteJson('/api/v1/account', ['password' => 'password'], $headers)->assertNoContent();
        $this->assertSoftDeleted($this->user);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/auth/me', $headers)->assertUnauthorized();
    }

    public function test_the_app_knows_whether_consent_is_needed(): void
    {
        $this->getJson('/api/v1/app-config')->assertExactJson(['data' => [
            'requires_consent' => false,
            'terms_url' => null,
            'privacy_url' => null,
            'institute' => ['website' => config('institute.contact.website'), 'phone' => config('institute.contact.phone')],
        ]]);
        config(['identity.terms_version' => '1', 'identity.terms_url' => 'https://example.test/terms']);
        $this->getJson('/api/v1/app-config')->assertJson(['data' => ['requires_consent' => true, 'terms_url' => 'https://example.test/terms']]);
    }
}
