<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\Actions\DeleteAccount;
use App\Modules\Identity\Actions\IssueSession;
use App\Modules\Identity\Actions\PurgeDeletedAccounts;
use App\Modules\Identity\Enums\RoleCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_registration_assigns_the_student_role(): void
    {
        $this->post('/register', [
            'name' => 'Rani', 'email' => 'rani@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertTrue(User::firstOrFail()->hasRole(RoleCode::Student));
    }

    public function test_suspended_users_are_signed_out_of_the_web(): void
    {
        $this->actingAs(User::factory()->suspended()->create())->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_changing_the_password_on_the_web_revokes_mobile_devices(): void
    {
        $user = User::factory()->create();
        app(IssueSession::class)->handle($user, 'Pixel', 'android');

        $user->update(['password' => 'kata-sandi-baru']);

        $this->assertSame(0, $user->mobileSessions()->active()->count());
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_deleted_accounts_are_anonymised_after_the_waiting_period(): void
    {
        $user = User::factory()->create(['email' => 'rani@example.com']);
        app(DeleteAccount::class)->handle($user);

        $this->assertSame(0, app(PurgeDeletedAccounts::class)->handle());
        $this->travel(15)->days();
        $this->assertSame(1, app(PurgeDeletedAccounts::class)->handle());
        $this->assertSame(0, app(PurgeDeletedAccounts::class)->handle());

        $this->assertDatabaseMissing('users', ['email' => 'rani@example.com']);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Deleted user']);
    }

    public function test_language_choice_is_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/locale', ['locale' => 'en'])->assertCookie('locale', 'en');
        $this->assertSame('en', $user->refresh()->locale);
        $this->put('/locale', ['locale' => 'fr'])->assertSessionHasErrors('locale');
    }
}
