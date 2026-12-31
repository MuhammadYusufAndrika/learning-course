<?php

namespace Tests\Feature\Notification;

use App\Models\User;
use App\Modules\Analytics\Events\AchievementEarned;
use App\Modules\Assessment\Events\AssessmentFinished;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Identity\Models\DeviceToken;
use App\Modules\Learning\Actions\RemindLearners;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Learning\Events\NewCourseAvailable;
use App\Modules\Learning\Models\LearningActivity;
use App\Modules\Notification\Models\UserNotification;
use App\Modules\Subscription\Enums\PurchaseKind;
use App\Modules\Subscription\Events\QuotaRanLow;
use App\Modules\Subscription\Events\StorePeriodStarted;
use App\Modules\Subscription\Events\SubscriptionPastDue;
use App\Support\Google\GoogleFailure;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\FakeGoogle;
use Tests\TestCase;

class PushTest extends TestCase
{
    use RefreshDatabase;

    private FakeGoogle $google;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->travelTo('2026-03-10 08:00:00');
        $this->google = new FakeGoogle;
        $this->user = User::factory()->withRole(RoleCode::Student)->create();
    }

    /** @return array<string, string> header dari perangkat yang baru masuk */
    private function device(string $token, ?User $user = null): array
    {
        $this->app['auth']->forgetGuards();
        $access = $this->postJson('/api/v1/auth/login', [
            'email' => ($user ?? $this->user)->email, 'password' => 'password', 'device_name' => 'Pixel', 'platform' => 'android',
        ])->json('data.access_token');
        $headers = ['Authorization' => "Bearer $access"];
        $this->putJson('/api/v1/devices/push-token', ['token' => $token], $headers)->assertNoContent();
        $this->app['auth']->forgetGuards();

        return $headers;
    }

    private function low(): void
    {
        QuotaRanLow::dispatch($this->user->id, 120, false);
    }

    public function test_every_signed_in_device_gets_the_message(): void
    {
        $this->device('phone');
        $this->device('tablet');
        $this->low();

        $this->assertSame(['phone', 'tablet'], array_column($this->google->pushes, 'fid'));
        $this->assertSame([
            'fid' => 'phone',
            'notification' => ['title' => 'Menit AI Anda hampir habis', 'body' => 'Sisa sekitar 2 menit.'],
            'data' => ['type' => 'quota_low', 'path' => '/billing'],
            'android' => ['priority' => 'HIGH', 'notification' => ['channel_id' => 'account']],
        ], $this->google->pushes[0]);
        $this->assertSame('sent', UserNotification::where('channel', 'push')->sole()->status);
    }

    public function test_push_can_be_turned_off_per_type(): void
    {
        $headers = $this->device('phone');
        $url = '/api/v1/notification-preferences';
        $this->putJson($url, ['type' => 'quota_low'], $headers)->assertUnprocessable();
        $this->putJson($url, ['type' => 'quota_low', 'push' => false], $headers)->assertOk()
            ->assertJsonPath('data.push.quota_low', false)->assertJsonPath('data.email.quota_low', true);
        $this->low();
        $this->assertSame([], $this->google->pushes);

        // Yang menyangkut uang selalu dikirim.
        SubscriptionPastDue::dispatch($this->user->id, 'Pro', CarbonImmutable::parse('2026-03-13 08:00'));
        StorePeriodStarted::dispatch($this->user->id, 'Pro', PurchaseKind::Renewal, CarbonImmutable::parse('2026-04-10 08:00'), true);
        $this->assertSame(['Paket Pro Anda gagal diperpanjang', 'Paket Pro Anda sudah diperpanjang'], array_column(array_column($this->google->pushes, 'notification'), 'title'));
    }

    public function test_a_test_result_is_pushed_only_when_the_student_did_not_wait_for_it(): void
    {
        $this->device('phone');
        $finish = fn (bool $isLate) => AssessmentFinished::dispatch($this->user->id, 'A', 'Tes A1', 70, true, null, $isLate);
        $finish(false);
        $this->assertSame([], $this->google->pushes);
        $finish(true);
        NewCourseAvailable::dispatch($this->user->id, 'C', 'Sehari-hari', 'A2');
        AchievementEarned::dispatch($this->user->id, 'Lesson Pertama', 'Selesaikan satu lesson.', 20);
        $this->assertSame([['assessment_result', 'study'], ['new_content', 'study']], array_map(
            fn (array $push) => [$push['data']['type'], $push['android']['notification']['channel_id']], $this->google->pushes,
        ));
    }

    public function test_a_device_that_signed_out_gets_nothing(): void
    {
        $headers = $this->device('phone');
        $this->postJson('/api/v1/auth/logout', [], $headers)->assertNoContent();
        $this->assertSame(0, DeviceToken::count());
        $this->low();
        $this->assertSame([], $this->google->pushes);
        $this->assertSame(0, UserNotification::where('channel', 'push')->count());

        // Mengganti password mengeluarkan semua perangkat.
        $this->device('phone');
        $this->user->update(['password' => 'Another-password-1']);
        $this->assertSame(0, DeviceToken::count());
    }

    public function test_a_phone_belongs_to_the_last_account_that_signed_in(): void
    {
        $this->device('phone');
        $other = User::factory()->withRole(RoleCode::Student)->create();
        $this->device('phone', $other);
        $this->low();
        $this->assertSame([], $this->google->pushes);
        $this->assertSame($other->id, DeviceToken::sole()->user_id);
    }

    public function test_a_dead_token_is_removed_and_an_outage_is_tried_again(): void
    {
        $this->device('gone');
        $this->google->pushErrors['gone'] = [404, 'UNREGISTERED'];
        $this->low();
        $this->assertSame(0, DeviceToken::count());

        $this->device('busy');
        $this->google->pushErrors['busy'] = [503, 'UNAVAILABLE'];

        try {
            $this->low();
            $this->fail('A temporary failure must be thrown so the queue tries again.');
        } catch (GoogleFailure) {
            $this->assertSame(1, DeviceToken::count());
        }
    }

    public function test_without_firebase_nothing_is_queued(): void
    {
        $this->device('phone');
        config(['services.firebase.service_account' => null]);
        $this->low();
        $this->assertSame(['email', 'in_app'], UserNotification::orderBy('channel')->pluck('channel')->all());
    }

    public function test_recent_learners_are_reminded_in_their_own_evening(): void
    {
        $study = fn (User $user, string $date) => LearningActivity::create([
            'user_id' => $user->id, 'type' => ActivityType::LessonCompleted, 'seconds' => 0, 'local_date' => $date, 'occurred_at' => $date.' 05:00:00',
        ]);
        $this->device('streak');
        $study($this->user, '2026-03-08');
        $study($this->user, '2026-03-09');

        foreach (['done' => '2026-03-10', 'stopped' => '2026-02-01'] as $token => $date) {
            $user = User::factory()->withRole(RoleCode::Student)->create();
            $this->device($token, $user);
            $study($user, $date);
        }

        $berlin = User::factory()->withRole(RoleCode::Student)->create(['timezone' => 'Europe/Berlin', 'locale' => 'en']);
        $this->device('berlin', $berlin);
        $study($berlin, '2026-03-07');

        // 12.00 UTC adalah pukul 19.00 di Jakarta.
        $this->travelTo('2026-03-10 12:00:00');
        app(RemindLearners::class)->handle();
        $this->assertSame(['streak'], array_column($this->google->pushes, 'fid'));
        $this->assertSame('Jaga 2 hari belajar beruntun Anda', $this->google->pushes[0]['notification']['title']);
        $this->assertSame('study', $this->google->pushes[0]['android']['notification']['channel_id']);

        $this->travelTo('2026-03-10 18:00:00');
        app(RemindLearners::class)->handle();
        $this->assertSame('Time for a little German?', $this->google->pushes[1]['notification']['title']);

        // Pengingat harian tidak memenuhi daftar pemberitahuan dan tidak dikirim lewat email.
        $this->assertSame(['push'], UserNotification::distinct()->pluck('channel')->all());
    }
}
