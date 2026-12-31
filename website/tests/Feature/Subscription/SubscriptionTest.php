<?php

namespace Tests\Feature\Subscription;

use App\Models\User;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Subscription\Actions\RevisePlan;
use App\Modules\Subscription\Contracts\AiQuota;
use App\Modules\Subscription\Contracts\EntitlementGate;
use App\Modules\Subscription\Contracts\StartedPeriod;
use App\Modules\Subscription\Enums\Feature;
use App\Modules\Subscription\Enums\PurchaseKind;
use App\Modules\Subscription\Enums\SubscriptionStatus;
use App\Modules\Subscription\Events\QuotaRanLow;
use App\Modules\Subscription\Events\SubscriptionCanceled;
use App\Modules\Subscription\Events\SubscriptionEnded;
use App\Modules\Subscription\Events\SubscriptionEnding;
use App\Modules\Subscription\Models\AiQuotaPeriod;
use App\Modules\Subscription\Models\Subscription;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Services\QuotaLedger;
use App\Modules\Subscription\Services\SubscriptionLifecycle;
use App\Support\Api\ApiException;
use Database\Seeders\ConversationSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private SubscriptionLifecycle $lifecycle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10 08:00:00');
        $this->user = User::factory()->withRole(RoleCode::Student)->create();
        $this->lifecycle = app(SubscriptionLifecycle::class);
    }

    private function buy(string $code): StartedPeriod
    {
        return $this->lifecycle->start($this->user->id, SubscriptionPlan::current($code)->id);
    }

    private function allows(Feature $feature): bool
    {
        app()->forgetScopedInstances();

        return app(EntitlementGate::class)->allows($this->user, $feature);
    }

    private function available(): int
    {
        return app(AiQuota::class)->summary($this->user)->available();
    }

    /** @return list<array{string, string, string, string}> kode paket, status, mulai, akhir */
    private function periods(): array
    {
        return array_values(Subscription::with('plan')->where('user_id', $this->user->id)->orderBy('id')->get()->map(fn (Subscription $row) => [
            $row->plan->code, $row->status->value, $row->starts_at->format('m-d'), $row->ends_at->format('m-d'),
        ])->all());
    }

    public function test_a_paid_plan_opens_features_and_quota_until_it_ends(): void
    {
        $this->assertFalse($this->allows(Feature::PremiumLessons));
        $this->assertSame(300, $this->available());

        $this->assertSame(PurchaseKind::New, $this->buy('basic')->kind);
        $this->assertTrue($this->allows(Feature::PremiumLessons));
        $this->assertNull(app(EntitlementGate::class)->limit($this->user, Feature::ExerciseDailyLimit));
        $this->assertSame(2, app(EntitlementGate::class)->limit($this->user, Feature::AdvancedEvaluations));
        $this->assertSame(1800, $this->available());

        // Akses berakhir tepat waktu, walau scheduler belum berjalan.
        $this->travelTo('2026-04-10 08:00:00');
        $this->assertFalse($this->allows(Feature::PremiumLessons));
        $this->assertSame(10, app(EntitlementGate::class)->limit($this->user, Feature::ExerciseDailyLimit));
        $this->assertSame(300, $this->available());
        $this->assertSame([['basic', 'active', '03-10', '04-10']], $this->periods());

        Event::fake([SubscriptionEnded::class]);
        $this->lifecycle->rollOverDue();
        $this->lifecycle->rollOverDue();
        $this->assertSame([['basic', 'expired', '03-10', '04-10']], $this->periods());
        Event::assertDispatchedTimes(SubscriptionEnded::class, 1);
        $this->assertSame(['new', 'ended'], Subscription::firstOrFail()->events->pluck('type')->all());
        $this->assertSame([], app(QuotaLedger::class)->mismatches());
    }

    public function test_an_early_renewal_continues_from_the_end(): void
    {
        $this->buy('basic');
        $this->travelTo('2026-04-01 08:00:00');
        $this->assertSame(PurchaseKind::Renewal, $this->buy('basic')->kind);
        $this->assertSame([['basic', 'active', '03-10', '04-10'], ['basic', 'pending', '04-10', '05-10']], $this->periods());

        // Kuota berikutnya belum bisa dipakai sekarang, dan sudah penuh begitu periodenya mulai.
        app(AiQuota::class)->reserve($this->user, $this->conversation(), 60, 900);
        $this->assertSame(900, $this->available());
        $this->travelTo('2026-04-10 08:00:00');
        $this->assertSame(1800, $this->available());
        $this->assertTrue($this->allows(Feature::PremiumLessons));

        Event::fake([SubscriptionEnded::class]);
        $this->lifecycle->rollOverDue();
        $this->assertSame([['basic', 'expired', '03-10', '04-10'], ['basic', 'active', '04-10', '05-10']], $this->periods());
        Event::assertNotDispatched(SubscriptionEnded::class);
        $this->assertSame([], app(QuotaLedger::class)->mismatches());
    }

    public function test_an_upgrade_starts_now_and_the_old_period_is_forfeited(): void
    {
        $this->buy('basic');
        $this->travelTo('2026-03-25 08:00:00');

        $quote = $this->lifecycle->quote($this->user, 'pro');
        $this->assertSame([PurchaseKind::Upgrade, 99_000, 1800], [$quote->kind, $quote->price, $quote->forfeitedSeconds]);
        $this->assertSame('2026-04-10', $quote->forfeitedUntil?->toDateString());

        $this->buy('pro');
        $this->assertSame([['basic', 'expired', '03-10', '03-25'], ['pro', 'active', '03-25', '04-25']], $this->periods());
        $this->assertSame(4500, $this->available());
        $this->assertNull(app(EntitlementGate::class)->limit($this->user, Feature::AdvancedEvaluations));
        $this->assertDatabaseHas('ai_quota_ledgers', ['type' => 'expire', 'seconds' => -1800, 'balance_after' => 0]);
        $this->assertSame('2026-04-10T08:00:00Z', Subscription::firstOrFail()->events()->where('type', 'replaced')->firstOrFail()->data['original_end'] ?? null);
        $this->assertSame([], app(QuotaLedger::class)->mismatches());
    }

    public function test_an_upgrade_keeps_a_next_period_that_is_already_paid(): void
    {
        $this->buy('basic');
        $this->buy('basic');
        $this->travelTo('2026-03-25 08:00:00');
        $this->buy('premium');

        $this->assertSame([
            ['basic', 'expired', '03-10', '03-25'], ['basic', 'pending', '04-25', '05-25'], ['premium', 'active', '03-25', '04-25'],
        ], $this->periods());
        $this->assertSame(9000, $this->available());

        $this->travelTo('2026-04-25 08:00:00');
        $this->assertSame(1800, $this->available());
        $this->assertSame(2, app(EntitlementGate::class)->limit($this->user, Feature::AdvancedEvaluations));
    }

    public function test_a_downgrade_waits_for_the_current_period(): void
    {
        $this->buy('pro');
        $this->assertSame(PurchaseKind::Downgrade, $this->buy('basic')->kind);
        $this->assertSame([['pro', 'active', '03-10', '04-10'], ['basic', 'pending', '04-10', '05-10']], $this->periods());
        $this->assertSame(4500, $this->available());

        // Hanya paket yang lebih tinggi yang masih bisa dibeli selama periode berikutnya sudah dibayar.
        $this->assertEquals(['basic' => null, 'pro' => null, 'premium' => PurchaseKind::Upgrade], $this->lifecycle->options($this->user));
        $this->expectExceptionObject(new ApiException('already_subscribed', 409, 'Your next period is already paid. You can buy this plan when that period has started.'));
        $this->lifecycle->quote($this->user, 'basic');
    }

    public function test_a_refund_takes_back_access_and_quota(): void
    {
        $first = $this->buy('basic');
        $this->buy('basic');
        $this->travelTo('2026-03-20 08:00:00');
        $this->lifecycle->refund($first->subscriptionId);
        $this->lifecycle->refund($first->subscriptionId);

        // Periode berikutnya yang sudah dibayar langsung menggantikan.
        $this->assertSame([['basic', 'refunded', '03-10', '03-20'], ['basic', 'active', '03-20', '04-20']], $this->periods());

        $this->lifecycle->refund(Subscription::latest('id')->firstOrFail()->id);
        $this->assertFalse($this->allows(Feature::PremiumLessons));
        $this->assertSame(300, $this->available());
        $this->assertSame([], app(QuotaLedger::class)->mismatches());
    }

    public function test_canceling_keeps_access_and_stops_reminders(): void
    {
        Event::fake([SubscriptionCanceled::class, SubscriptionEnding::class]);
        $this->buy('basic');
        Sanctum::actingAs($this->user);
        $this->postJson('/api/v1/subscription/cancel')->assertOk()
            ->assertJsonPath('data.is_canceled', true)->assertJsonPath('data.paid_until', '2026-04-10T08:00:00Z');
        $this->postJson('/api/v1/subscription/cancel')->assertOk();
        Event::assertDispatchedTimes(SubscriptionCanceled::class, 1);
        $this->assertTrue($this->allows(Feature::PremiumLessons));

        $this->travelTo('2026-04-08 08:00:00');
        $this->lifecycle->remind();
        Event::assertNotDispatched(SubscriptionEnding::class);

        $this->travelTo('2026-04-10 08:00:00');
        $this->lifecycle->rollOverDue();
        $this->assertSame('canceled', $this->periods()[0][1]);
        $this->postJson('/api/v1/subscription/cancel')->assertStatus(409)->assertJsonPath('error.code', 'no_subscription');
    }

    public function test_reminders_are_sent_once_for_each_step(): void
    {
        Event::fake([SubscriptionEnding::class]);
        $this->buy('basic');

        foreach (['2026-04-02 08:00:00' => 0, '2026-04-03 09:00:00' => 1, '2026-04-05 09:00:00' => 1, '2026-04-07 09:00:00' => 2, '2026-04-09 09:00:00' => 3, '2026-04-10 07:00:00' => 3] as $time => $count) {
            $this->travelTo($time);
            $this->lifecycle->remind();
            Event::assertDispatchedTimes(SubscriptionEnding::class, $count);
        }

        $this->buy('basic');
        $this->travelTo('2026-05-10 07:00:00');
        $this->lifecycle->remind();
        // Baris lama sudah lewat; periode baru masih berstatus pending sampai scheduler berjalan.
        $this->lifecycle->rollOverDue();
        $this->lifecycle->remind();
        Event::assertDispatchedTimes(SubscriptionEnding::class, 4);
    }

    public function test_suspending_closes_access_until_it_is_restored(): void
    {
        $this->buy('basic');
        $admin = User::factory()->create();
        $row = Subscription::firstOrFail();
        $this->lifecycle->suspend($row, true, 'Chargeback', $admin);
        $this->assertFalse($this->allows(Feature::PremiumLessons));
        $this->assertSame(300, $this->available());
        $this->assertNull($this->lifecycle->options($this->user)['pro']);

        $this->lifecycle->suspend($row, false, 'Resolved', $admin);
        $this->assertTrue($this->allows(Feature::PremiumLessons));
        $this->assertSame(1800, $this->available());
        $this->assertSame($admin->id, $row->events()->where('type', 'suspended')->firstOrFail()->actor_id);
    }

    public function test_the_database_refuses_a_second_running_subscription(): void
    {
        $this->buy('basic');
        $this->expectException(UniqueConstraintViolationException::class);
        Subscription::create([
            'user_id' => $this->user->id, 'subscription_plan_id' => SubscriptionPlan::current('pro')->id,
            'status' => SubscriptionStatus::Active, 'starts_at' => now(), 'ends_at' => now()->addMonth(),
        ]);
    }

    public function test_a_price_change_leaves_existing_subscriptions_alone(): void
    {
        $old = SubscriptionPlan::current('basic');
        $this->buy('basic');
        $new = app(RevisePlan::class)->handle('basic', ['price' => 59_000, 'ai_quota_seconds' => 600], [Feature::PremiumAssessments->value => false]);

        $this->assertSame([2, 59_000, true], [$new->version, $new->price, $new->fresh()?->is_active]);
        $this->assertSame([49_000, false], [$old->fresh()?->price, $old->fresh()?->is_active]);
        $this->assertTrue($this->allows(Feature::PremiumAssessments));
        $this->assertSame(1800, $this->available());

        // Nama tidak mengubah isi paket, jadi tidak perlu versi baru.
        $this->assertSame(2, app(RevisePlan::class)->handle('basic', ['name' => 'Dasar'])->version);
        $this->getJson('/api/v1/subscription/plans')->assertOk()
            ->assertJsonPath('data.*.code', ['free', 'basic', 'pro', 'premium'])
            ->assertJsonPath('data.1.name', 'Dasar')->assertJsonPath('data.1.price', 59_000)
            ->assertJsonPath('data.0.features', fn (array $features) => $features['exercises.daily_limit'] === 10 && $features['analytics'] === false);
    }

    public function test_the_api_describes_the_current_plan(): void
    {
        Sanctum::actingAs($this->user);
        $this->getJson('/api/v1/subscription/current')->assertOk()
            ->assertJsonPath('data.plan.code', 'free')->assertJsonPath('data.is_paid', false)->assertJsonPath('data.ends_at', null);
        $this->buy('pro');
        $this->buy('basic');
        $this->getJson('/api/v1/subscription/current')->assertOk()
            ->assertJsonPath('data.plan.code', 'pro')->assertJsonPath('data.next.plan.code', 'basic')
            ->assertJsonPath('data.paid_until', '2026-05-10T08:00:00Z');
        $this->getJson('/api/v1/subscription/history')->assertOk()->assertJsonPath('data.*.status', ['pending', 'active']);
        $this->getJson('/api/v1/subscription/entitlements')->assertOk()->assertJsonFragment(['lessons.premium' => true, 'conversation.history' => null]);
    }

    /** @return iterable<string, array{int, bool|null}> */
    public static function usage(): iterable
    {
        yield 'enough left' => [200, null];
        yield 'at twenty percent' => [240, false];
        yield 'not enough for another conversation' => [245, true];
    }

    #[DataProvider('usage')]
    public function test_a_warning_is_sent_when_minutes_run_low(int $used, ?bool $isEmpty): void
    {
        Event::fake([QuotaRanLow::class]);
        $quota = app(AiQuota::class);
        $quota->reserve($this->user, $session = $this->conversation(), 60, 900);
        $quota->settle($session, $used);
        $quota->settle($session, $used);

        if ($isEmpty === null) {
            Event::assertNotDispatched(QuotaRanLow::class);
        } else {
            Event::assertDispatchedTimes(QuotaRanLow::class, 1);
            Event::assertDispatched(QuotaRanLow::class, fn (QuotaRanLow $event) => $event->isEmpty === $isEmpty && $event->secondsLeft === 300 - $used);
        }
    }

    public function test_a_conversation_across_an_upgrade_is_charged_to_the_old_period(): void
    {
        $this->buy('basic');
        $quota = app(AiQuota::class);
        $quota->reserve($this->user, $session = $this->conversation(), 60, 900);
        $this->buy('pro');
        $this->assertSame(120, $quota->settle($session, 120));
        $this->assertSame(4500, $this->available());
        $this->assertSame(120, AiQuotaPeriod::whereNotNull('subscription_id')->orderBy('id')->firstOrFail()->used_seconds);
        $this->assertSame([], app(QuotaLedger::class)->mismatches());
    }

    private function conversation(): int
    {
        $this->seed(ConversationSeeder::class);

        return (int) DB::table('ai_sessions')->insertGetId([
            'public_id' => (string) str()->ulid(), 'user_id' => $this->user->id, 'mode' => 'free', 'status' => 'completed',
            'ai_tutor_id' => DB::table('ai_tutors')->value('id'), 'cefr_level_id' => DB::table('cefr_levels')->value('id'),
            'ai_provider_id' => DB::table('ai_providers')->value('id'), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
