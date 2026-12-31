<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Modules\Identity\Actions\TwoFactorChallenge;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Identity\Enums\UserStatus;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const DEVICE = ['device_name' => 'Pixel 9', 'platform' => 'android'];

    /** @return array{access_token: string, refresh_token: string, session_id: string} */
    private function signIn(User $user): array
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password', ...self::DEVICE])
            ->assertOk()->json('data');
    }

    private function me(string $token): TestResponse
    {
        // Guard menyimpan user antar permintaan di dalam satu test.
        Auth::forgetGuards();

        return $this->withToken($token)->getJson('/api/v1/auth/me');
    }

    private function refresh(string $token): TestResponse
    {
        return $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $token]);
    }

    public function test_register_creates_a_student_and_signs_in(): void
    {
        Notification::fake();

        $data = $this->postJson('/api/v1/auth/register', [
            'name' => 'Rani', 'email' => 'Rani@Example.com',
            'password' => 'password', 'password_confirmation' => 'password', ...self::DEVICE,
        ])->assertCreated()->json('data');

        $user = User::where('email', 'rani@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole(RoleCode::Student));
        $this->assertNotNull($user->profile);
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->me($data['access_token'])->assertOk()
            ->assertJsonPath('data.id', $user->public_id)
            ->assertJsonPath('data.email_verified', false);
    }

    public function test_consent_is_required_and_stored_once_documents_exist(): void
    {
        config(['identity.terms_version' => '2027-01']);
        $input = ['name' => 'Rani', 'email' => 'rani@example.com', 'password' => 'password', 'password_confirmation' => 'password', ...self::DEVICE];

        $this->postJson('/api/v1/auth/register', $input)->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => ['accept_terms']]]);
        $this->postJson('/api/v1/auth/register', [...$input, 'accept_terms' => true])->assertCreated();

        $this->assertDatabaseHas('user_consents', ['type' => 'terms', 'document_version' => '2027-01']);
    }

    public function test_tokens_are_stored_only_as_hashes(): void
    {
        $tokens = $this->signIn(User::factory()->create());

        $this->assertDatabaseMissing('user_sessions', ['refresh_token_hash' => $tokens['refresh_token']]);
        $this->assertDatabaseHas('user_sessions', ['refresh_token_hash' => hash('sha256', $tokens['refresh_token'])]);
    }

    public function test_wrong_password_and_unknown_email_get_the_same_answer(): void
    {
        $user = User::factory()->create();

        $wrong = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'salah', ...self::DEVICE]);
        $unknown = $this->postJson('/api/v1/auth/login', ['email' => 'none@example.com', 'password' => 'salah', ...self::DEVICE]);

        $wrong->assertUnprocessable()->assertJsonPath('error.code', 'invalid_credentials');
        $this->assertSame($wrong->json('error.message'), $unknown->json('error.message'));
        $this->assertSame($wrong->status(), $unknown->status());
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();
        $input = ['email' => $user->email, 'password' => 'salah', ...self::DEVICE];

        foreach (range(1, 5) as $_) {
            $this->postJson('/api/v1/auth/login', $input)->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', $input)->assertTooManyRequests()
            ->assertJsonPath('error.code', 'rate_limited')->assertHeader('Retry-After');
    }

    public function test_errors_have_one_shape_and_a_request_id(): void
    {
        $response = $this->getJson('/api/v1/auth/me')->assertUnauthorized()
            ->assertJsonStructure(['error' => ['code', 'message', 'details', 'request_id']]);
        $this->assertSame($response->headers->get('X-Request-Id'), $response->json('error.request_id'));

        $this->getJson('/api/v1/tidak-ada')->assertNotFound()->assertJsonPath('error.code', 'not_found');
        $this->postJson('/api/v1/auth/login')->assertUnprocessable()->assertJsonPath('error.code', 'validation_failed');
    }

    public function test_messages_follow_accept_language(): void
    {
        $this->getJson('/api/v1/auth/me', ['Accept-Language' => 'id-ID'])
            ->assertJsonPath('error.message', 'Silakan masuk kembali.');
    }

    public function test_expired_access_token_is_reported_as_expired(): void
    {
        $tokens = $this->signIn(User::factory()->create());
        $this->me($tokens['access_token'])->assertOk();

        $this->travel(31)->minutes();
        $this->me($tokens['access_token'])->assertUnauthorized()->assertJsonPath('error.code', 'token_expired');
    }

    public function test_refresh_rotates_both_tokens(): void
    {
        $first = $this->signIn(User::factory()->create());
        $second = $this->refresh($first['refresh_token'])->assertOk()->json('data');

        $this->assertSame($first['session_id'], $second['session_id']);
        $this->assertNotSame($first['refresh_token'], $second['refresh_token']);
        $this->me($first['access_token'])->assertUnauthorized();
        $this->me($second['access_token'])->assertOk();
    }

    public function test_reusing_an_old_refresh_token_revokes_the_device(): void
    {
        $first = $this->signIn(User::factory()->create());
        $second = $this->refresh($first['refresh_token'])->json('data');

        $this->travel(31)->seconds();
        $this->refresh($first['refresh_token'])->assertUnauthorized()->assertJsonPath('error.code', 'invalid_refresh_token');

        $this->me($second['access_token'])->assertUnauthorized();
        $this->refresh($second['refresh_token'])->assertUnauthorized();
        $this->assertDatabaseHas('user_sessions', ['revoke_reason' => 'refresh_token_reused']);
    }

    public function test_a_lost_refresh_response_can_be_retried_briefly(): void
    {
        $first = $this->signIn(User::factory()->create());
        $this->refresh($first['refresh_token'])->assertOk();

        $this->travel(10)->seconds();
        $retry = $this->refresh($first['refresh_token'])->assertOk()->json('data');
        $this->me($retry['access_token'])->assertOk();
    }

    public function test_refresh_token_expires(): void
    {
        $tokens = $this->signIn(User::factory()->create());

        $this->travel(61)->days();
        $this->refresh($tokens['refresh_token'])->assertUnauthorized();
    }

    public function test_logout_revokes_only_the_current_device(): void
    {
        $user = User::factory()->create();
        $phone = $this->signIn($user);
        $tablet = $this->signIn($user);

        $this->withToken($phone['access_token'])->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->me($phone['access_token'])->assertUnauthorized();
        $this->refresh($phone['refresh_token'])->assertUnauthorized();
        $this->me($tablet['access_token'])->assertOk();
    }

    public function test_devices_can_be_listed_and_revoked_by_their_owner_only(): void
    {
        $user = User::factory()->create();
        $phone = $this->signIn($user);
        $tablet = $this->signIn($user);
        $other = $this->signIn(User::factory()->create());

        $this->withToken($phone['access_token'])->getJson('/api/v1/auth/sessions')->assertOk()->assertJsonCount(2, 'data');
        $this->withToken($phone['access_token'])->deleteJson("/api/v1/auth/sessions/{$other['session_id']}")->assertNotFound();
        $this->withToken($phone['access_token'])->deleteJson("/api/v1/auth/sessions/{$tablet['session_id']}")->assertNoContent();

        $this->me($tablet['access_token'])->assertUnauthorized();
        $this->me($other['access_token'])->assertOk();
    }

    public function test_forgot_password_does_not_reveal_accounts(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertOk();
        $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'none@example.com'])->assertOk();

        $this->assertSame($known->json(), $unknown->json());
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_signs_out_every_device(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $tokens = $this->signIn($user);
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $mail) use ($user): bool {
            $input = ['email' => $user->email, 'password' => 'kata-sandi-baru', 'password_confirmation' => 'kata-sandi-baru'];
            $this->postJson('/api/v1/auth/reset-password', [...$input, 'token' => 'palsu'])
                ->assertUnprocessable()->assertJsonPath('error.code', 'invalid_reset_token');
            $this->postJson('/api/v1/auth/reset-password', [...$input, 'token' => $mail->token])->assertOk();

            return true;
        });

        $this->me($tokens['access_token'])->assertUnauthorized();
        $this->refresh($tokens['refresh_token'])->assertUnauthorized();
    }

    public function test_two_factor_accounts_get_a_single_use_challenge(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $login = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password', ...self::DEVICE])
            ->assertOk()->assertJsonPath('data.two_factor_required', true)->assertJsonMissingPath('data.access_token');
        $challenge = ['challenge_token' => $login->json('data.challenge_token'), ...self::DEVICE];

        $this->postJson('/api/v1/auth/two-factor-challenge', [...$challenge, 'recovery_code' => 'salah'])
            ->assertUnprocessable()->assertJsonPath('error.code', 'invalid_two_factor_code');

        $tokens = $this->postJson('/api/v1/auth/two-factor-challenge', [...$challenge, 'recovery_code' => 'recovery-code-1'])
            ->assertOk()->json('data');
        $this->me($tokens['access_token'])->assertOk();

        $this->postJson('/api/v1/auth/two-factor-challenge', [...$challenge, 'recovery_code' => 'recovery-code-1'])->assertUnauthorized();
    }

    public function test_two_factor_attempts_are_limited_across_challenges(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $codes = [];

        foreach (range(1, 6) as $_) {
            $token = app(TwoFactorChallenge::class)->create($user);
            // Email berbeda-beda melewati batas route, sehingga batas per akun yang diuji.
            $codes[] = $this->postJson('/api/v1/auth/two-factor-challenge', [
                'email' => "x{$_}@example.com", 'challenge_token' => $token, 'recovery_code' => 'salah', ...self::DEVICE,
            ])->status();
        }

        $this->assertSame([422, 422, 422, 422, 422, 429], $codes);
    }

    public function test_suspended_accounts_cannot_use_the_api(): void
    {
        $user = User::factory()->create();
        $tokens = $this->signIn($user);
        $user->forceFill(['status' => UserStatus::Suspended])->save();

        $this->me($tokens['access_token'])->assertForbidden()->assertJsonPath('error.code', 'account_suspended');
        $this->refresh($tokens['refresh_token'])->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password', ...self::DEVICE])
            ->assertForbidden()->assertJsonPath('error.code', 'account_suspended');
    }

    public function test_a_web_session_does_not_authenticate_the_api(): void
    {
        $this->actingAs(User::factory()->create(), 'web')->getJson('/api/v1/auth/me')->assertUnauthorized();
    }
}
