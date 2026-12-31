<?php

namespace Tests\Feature\Notification;

use App\Models\User;
use App\Modules\Analytics\Events\AchievementEarned;
use App\Modules\Assessment\Events\AssessmentFinished;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Identity\Events\AccountPurged;
use App\Modules\Learning\Events\NewCourseAvailable;
use App\Modules\Notification\Enums\NotificationType;
use App\Modules\Notification\Mail\NotificationEmail;
use App\Modules\Notification\Models\Notification as Message;
use App\Modules\Notification\Models\UserNotification;
use App\Modules\Payment\Enums\PaymentProblem;
use App\Modules\Payment\Events\PaymentFailed;
use App\Modules\Payment\Events\PaymentNeedsReview;
use App\Modules\Payment\Events\PaymentRefunded;
use App\Modules\Payment\Events\PaymentSucceeded;
use App\Modules\Subscription\Enums\PurchaseKind;
use App\Modules\Subscription\Events\QuotaRanLow;
use App\Modules\Subscription\Events\SubscriptionCanceled;
use App\Modules\Subscription\Events\SubscriptionEnded;
use App\Modules\Subscription\Events\SubscriptionEnding;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->travelTo('2026-03-10 08:00:00');
        $this->user = User::factory()->withRole(RoleCode::Student)->create(['name' => 'Budi']);
        Sanctum::actingAs($this->user);
    }

    private function succeed(PurchaseKind $kind = PurchaseKind::New): void
    {
        // 18.00 UTC adalah hari berikutnya di Jakarta.
        PaymentSucceeded::dispatch($this->user->id, 'PAY1', 'Pro', 99_000, 'IDR', $kind, CarbonImmutable::parse('2026-03-10 18:00'), CarbonImmutable::parse('2026-04-10 18:00'));
    }

    public function test_a_payment_is_confirmed_in_the_app_and_by_email(): void
    {
        $this->succeed();
        $this->getJson('/api/v1/notifications')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.unread_count', 1)
            ->assertJsonPath('data.0.type', 'payment_succeeded')
            ->assertJsonPath('data.0.title', 'Paket Pro Anda aktif')
            ->assertJsonPath('data.0.body', 'Kami menerima Rp99.000. Paket Anda aktif sampai 11 April 2026.')
            ->assertJsonPath('data.0.path', '/billing/payments/PAY1');

        Notification::assertSentToTimes($this->user, NotificationEmail::class, 1);
        Notification::assertSentTo($this->user, NotificationEmail::class, function (NotificationEmail $mail) {
            app()->setLocale('id');
            $html = (string) $mail->toMail($this->user)->render();
            app()->setLocale('en');

            return str_contains($html, 'Halo Budi,') && str_contains($html, 'Rp99.000') && str_contains($html, url('/billing/payments/PAY1')) && ! str_contains($html, 'Regards');
        });
        $this->assertSame('sent', UserNotification::where('channel', 'email')->firstOrFail()->status);
        $this->assertSame('en', app()->getLocale());
    }

    public function test_the_language_follows_the_receiver(): void
    {
        $this->user->update(['locale' => 'en']);
        $this->succeed(PurchaseKind::Renewal);
        $this->getJson('/api/v1/notifications')->assertJsonPath('data.0.title', 'Payment for your Pro plan received')
            ->assertJsonPath('data.0.body', 'We received Rp99.000. The paid period runs from 11 March 2026 to 11 April 2026.');
    }

    public function test_every_event_reaches_the_user(): void
    {
        $id = $this->user->id;
        $end = CarbonImmutable::parse('2026-03-17 08:00');
        PaymentFailed::dispatch($id, 'P', 'Basic', false);
        PaymentFailed::dispatch($id, 'P', 'Basic', true);
        PaymentRefunded::dispatch($id, 'P', 'Basic', 10_000, 'IDR', false);
        PaymentRefunded::dispatch($id, 'P', 'Basic', 39_000, 'IDR', true);
        SubscriptionEnding::dispatch($id, 'Basic', $end, 7);
        SubscriptionEnded::dispatch($id, 'Basic');
        SubscriptionCanceled::dispatch($id, 'Basic', $end);
        QuotaRanLow::dispatch($id, 130, false);
        QuotaRanLow::dispatch($id, 0, true);
        event(new Registered($this->user));
        AssessmentFinished::dispatch($id, 'A', 'Tes A1', 80, true, null, false);
        AssessmentFinished::dispatch($id, 'A', 'Tes A1', 40, false, null, false);
        AssessmentFinished::dispatch($id, 'A', 'Placement Test', 40, null, 'A2', true);
        NewCourseAvailable::dispatch($id, 'C', 'Sehari-hari', 'A2');
        AchievementEarned::dispatch($id, 'Lesson Pertama', 'Selesaikan satu lesson.', 20);

        $rows = Message::orderBy('id')->get();
        $this->assertSame(
            ['payment_failed', 'payment_expired', 'payment_refunded', 'payment_refunded', 'subscription_ending', 'subscription_ended', 'subscription_canceled', 'quota_low', 'quota_low',
                'welcome', 'assessment_result', 'assessment_result', 'assessment_result', 'new_content', 'achievement_earned'],
            $rows->map(fn (Message $row) => $row->type->value)->all(),
        );

        foreach ($rows as $row) {
            // Semua teks punya terjemahan dan semua nilainya terisi.
            $this->assertDoesNotMatchRegularExpression('/(^|\s):[a-z]|\b(the|your|you)\b/i', $row->title.' '.$row->body);
        }

        $this->assertSame(['Anda lulus: Tes A1', 'Hasil Tes A1', 'Hasil Placement Test'], $rows->where('type', NotificationType::AssessmentResult)->pluck('title')->all());
        $this->assertStringContainsString('level A2', $rows[12]->body);
        $this->assertSame('/learn/assessment-attempts/A', $rows[12]->path());

        // Yang sampai ke email hanya urusan paket dan pembayaran.
        Notification::assertSentToTimes($this->user, NotificationEmail::class, 7);
    }

    public function test_optional_emails_can_be_turned_off_but_payment_emails_cannot(): void
    {
        $url = '/api/v1/notification-preferences';
        $this->getJson($url)->assertOk()->assertExactJson(['data' => [
            'email' => ['subscription_ending' => true, 'subscription_ended' => true, 'quota_low' => true],
            'push' => [
                'subscription_ending' => true, 'subscription_ended' => true, 'quota_low' => true, 'study_reminder' => true,
                'assessment_result' => true, 'new_content' => true,
            ],
        ]]);
        $this->putJson($url, ['type' => 'quota_low', 'email' => false])->assertOk()->assertJsonPath('data.email.quota_low', false);
        $this->putJson($url, ['type' => 'payment_succeeded', 'email' => false])->assertUnprocessable();

        QuotaRanLow::dispatch($this->user->id, 60, false);
        Notification::assertNothingSent();
        $this->getJson('/api/v1/notifications')->assertJsonCount(1, 'data');
        $this->succeed();
        Notification::assertCount(1);
    }

    public function test_finance_hears_about_payments_that_need_a_check(): void
    {
        $finance = User::factory()->withRole(RoleCode::FinanceAdmin)->create();
        PaymentNeedsReview::dispatch('PAY1', 'GC-PAY1', PaymentProblem::Mismatch);
        $this->assertSame([$finance->id], UserNotification::where('channel', 'in_app')->pluck('user_id')->all());
        $this->assertSame('/admin/transactions/PAY1', Message::firstOrFail()->path());
    }

    public function test_reading(): void
    {
        $this->succeed();
        $this->succeed();
        $ids = $this->getJson('/api/v1/notifications')->json('data.*.id');
        $other = User::factory()->withRole(RoleCode::Student)->create();
        Sanctum::actingAs($other);
        $this->getJson('/api/v1/notifications')->assertJsonCount(0, 'data');
        $this->postJson('/api/v1/notifications/read', ['ids' => $ids])->assertOk();
        $this->actingAs($other, 'web')->get("/notifications/{$ids[0]}/open")->assertNotFound();

        Sanctum::actingAs($this->user);
        $this->postJson('/api/v1/notifications/read', ['ids' => [$ids[0]]])->assertJsonPath('data.unread_count', 1);
        $this->actingAs($this->user, 'web')->get("/notifications/{$ids[1]}/open")->assertRedirect(url('/billing/payments/PAY1'));
        $this->get('/notifications')->assertInertia(fn (AssertableInertia $page) => $page->component('notifications')->has('notifications.data', 2)->where('unreadNotifications', 0));
        $this->get('/settings/notifications')->assertInertia(fn (AssertableInertia $page) => $page->component('settings/notifications')->has('preferences', 6));
        $this->put('/settings/notifications', ['type' => 'quota_low', 'email' => false])->assertRedirect();
        $this->assertDatabaseHas('notification_preferences', ['user_id' => $this->user->id, 'type' => 'quota_low', 'email' => false]);
    }

    public function test_a_deleted_account_gets_nothing_and_leaves_nothing(): void
    {
        $this->succeed();
        $this->user->delete();
        $this->succeed();
        $this->assertDatabaseCount('notifications', 1);
        AccountPurged::dispatch($this->user->id);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('user_notifications', 0);
    }

    public function test_every_type_has_a_label(): void
    {
        $this->assertCount(count(NotificationType::cases()), array_unique(array_map(fn (NotificationType $type) => $type->label(), NotificationType::cases())));
    }
}
