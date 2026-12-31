<?php

namespace Tests\Feature\Payment;

use App\Models\User;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Payment\Actions\ReconcileStorePurchases;
use App\Modules\Payment\Jobs\ProcessStoreWebhook;
use App\Modules\Payment\Models\PaymentWebhookEvent;
use App\Modules\Payment\Models\StoreTransaction;
use App\Modules\Subscription\Actions\RevisePlan;
use App\Modules\Subscription\Contracts\AiQuota;
use App\Modules\Subscription\Contracts\EntitlementGate;
use App\Modules\Subscription\Contracts\PlanPurchases;
use App\Modules\Subscription\Enums\Feature;
use App\Modules\Subscription\Enums\SubscriptionStatus;
use App\Modules\Subscription\Events\StorePeriodStarted;
use App\Modules\Subscription\Events\SubscriptionCanceled;
use App\Modules\Subscription\Events\SubscriptionEnded;
use App\Modules\Subscription\Events\SubscriptionPastDue;
use App\Modules\Subscription\Models\Subscription;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Services\QuotaLedger;
use App\Modules\Subscription\Services\SubscriptionLifecycle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\Support\FakeGoogle;
use Tests\TestCase;

class StorePurchaseTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/api/v1/store-purchases/google';

    private FakeGoogle $google;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10 08:00:00');
        $this->google = new FakeGoogle;
        $this->google->sell('basic', 'pro', 'premium');
        $this->user = User::factory()->withRole(RoleCode::Student)->create();
        Sanctum::actingAs($this->user);
        Event::fake([StorePeriodStarted::class, SubscriptionCanceled::class, SubscriptionEnded::class, SubscriptionPastDue::class]);
    }

    protected function tearDown(): void
    {
        // Setiap skenario harus meninggalkan ledger yang cocok dengan ringkasannya.
        $this->assertSame([], app(QuotaLedger::class)->mismatches());
        parent::tearDown();
    }

    /** @param array<string, mixed> $extra */
    private function buy(string $plan = 'basic', string $token = 'T1', string $until = '2026-04-10T08:00:00Z', string $order = 'GPA.1', string $state = 'ACTIVE', array $extra = []): void
    {
        $this->google->buy($token, $this->user->public_id, $plan, $until, $order, $state, $extra);
    }

    private function submit(string $token = 'T1'): TestResponse
    {
        return $this->postJson(self::URL, ['purchase_token' => $token]);
    }

    private function notify(string $token = 'T1', int $type = 2, ?string $id = null): void
    {
        $this->postJson('/api/v1/webhooks/google-play', $this->google->message(['subscriptionNotification' => ['version' => '1.0', 'notificationType' => $type, 'purchaseToken' => $token]], $id), [
            'Authorization' => 'Bearer '.$this->google->token(),
        ])->assertOk();
    }

    private function quota(): int
    {
        return app(AiQuota::class)->summary($this->user)->available();
    }

    private function seconds(string $plan): int
    {
        return SubscriptionPlan::current($plan)->ai_quota_seconds;
    }

    public function test_the_options_say_what_each_plan_would_do(): void
    {
        $this->getJson(self::URL)->assertOk()->assertJsonPath('data.is_configured', true)->assertJsonPath('data.account_id', $this->user->public_id)
            ->assertJsonPath('data.blocked_by', null)
            ->assertJsonPath('data.products.*.action', ['buy', 'buy', 'buy'])
            ->assertJsonPath('data.products.0', ['plan_code' => 'basic', 'product_id' => 'plan_basic', 'base_plan_id' => 'monthly', 'action' => 'buy']);

        $this->buy('pro');
        $this->submit()->assertOk();
        $this->getJson(self::URL)->assertJsonPath('data.products.*.action', ['downgrade', 'current', 'upgrade'])->assertJsonPath('data.blocked_by', null);
    }

    public function test_a_purchase_is_checked_with_google_and_opens_the_plan(): void
    {
        $this->buy();
        $this->submit()->assertOk()->assertExactJson(['data' => [
            'store' => 'google', 'plan_code' => 'basic', 'state' => 'active', 'expires_at' => '2026-04-10T08:00:00Z', 'is_renewing' => true,
        ]]);

        $this->assertSame(['T1'], $this->google->acknowledged);
        $this->assertSame($this->seconds('basic'), $this->quota());
        $this->assertTrue(app(EntitlementGate::class)->allows($this->user, Feature::PremiumLessons));
        $this->getJson('/api/v1/subscription/current')->assertJson(['data' => [
            'plan' => ['code' => 'basic'], 'is_paid' => true, 'source' => 'google', 'is_auto_renewing' => true, 'is_canceled' => false, 'ends_at' => '2026-04-10T08:00:00Z', 'renews_as' => null,
        ]]);
        Event::assertDispatched(StorePeriodStarted::class, 1);

        // Token tidak tersimpan dalam bentuk yang bisa dibaca.
        $this->assertStringNotContainsString('T1', (string) DB::table('store_transactions')->value('purchase_token'));

        // Mengirim ulang, misalnya saat memulihkan pembelian, tidak menambah apa pun.
        $this->submit()->assertOk();
        $this->assertSame(1, Subscription::count());
        $this->assertSame($this->seconds('basic'), $this->quota());
        $this->assertSame(['T1'], $this->google->acknowledged);
        Event::assertDispatched(StorePeriodStarted::class, 1);
    }

    public function test_a_made_up_or_unpaid_purchase_opens_nothing(): void
    {
        $this->submit('made-up')->assertUnprocessable()->assertJsonPath('error.code', 'purchase_not_found');

        $this->buy(state: 'PENDING');
        $this->submit()->assertOk()->assertJsonPath('data.state', 'pending');
        $this->buy(until: '2026-03-01T08:00:00Z', state: 'EXPIRED');
        $this->submit()->assertOk()->assertJsonPath('data.state', 'expired');

        $this->assertSame(0, Subscription::count());
        $this->assertSame([], $this->google->acknowledged);

        // Pembayaran tunainya masuk kemudian.
        $this->buy();
        $this->notify(type: 4);
        $this->assertSame(1, Subscription::count());
    }

    public function test_a_purchase_cannot_be_used_by_another_account(): void
    {
        $this->buy();
        $other = User::factory()->withRole(RoleCode::Student)->create();
        Sanctum::actingAs($other);
        $this->submit()->assertConflict()->assertJsonPath('error.code', 'purchase_of_another_account');

        // Juga jika Google tidak membawa penanda akunnya, tetapi tokennya sudah pernah dipakai.
        Sanctum::actingAs($this->user);
        $this->google->purchases['T1']['externalAccountIdentifiers'] = [];
        $this->submit()->assertOk();
        Sanctum::actingAs($other);
        $this->submit()->assertConflict();
        $this->assertSame([$this->user->id], Subscription::pluck('user_id')->all());
    }

    public function test_a_renewal_opens_a_new_month_with_fresh_minutes(): void
    {
        $this->buy();
        $this->submit();
        app(QuotaLedger::class)->adjust($this->user, -600, 'used', $this->user, 'k');

        // Harga di web naik; perpanjangan memakai kuota paket yang berlaku saat itu.
        $plan = SubscriptionPlan::current('basic');
        app(RevisePlan::class)->handle('basic', ['name' => $plan->name, 'price' => $plan->price, 'ai_quota_seconds' => 5000, 'is_active' => true], $plan->featureValues());

        $this->travelTo('2026-04-10 07:59:00');
        $this->buy(until: '2026-05-10T08:00:00Z', order: 'GPA.1..0');
        $this->notify(id: 'same');
        $this->notify(id: 'same');
        $this->notify();

        $this->assertSame([SubscriptionStatus::Expired, SubscriptionStatus::Active], Subscription::orderBy('id')->get()->pluck('status')->all());
        $this->assertSame(5000, $this->quota());
        $this->assertSame('2026-05-10T08:00:00Z', $this->getJson('/api/v1/subscription/current')->json('data.ends_at'));
        $this->assertSame(2, PaymentWebhookEvent::where('status', 'processed')->count());
        Event::assertNotDispatched(SubscriptionEnded::class);
    }

    public function test_a_late_renewal_message_does_not_end_the_plan(): void
    {
        $this->buy();
        $this->submit();
        $this->travelTo('2026-04-10 08:00:30');
        app(SubscriptionLifecycle::class)->rollOverDue();
        $this->assertSame(SubscriptionStatus::Active, Subscription::firstOrFail()->status);
        Event::assertNotDispatched(SubscriptionEnded::class);

        // Rekonsiliasi bertanya sendiri begitu tanggalnya lewat.
        $this->buy(until: '2026-05-10T08:00:00Z', order: 'GPA.1..0');
        app(ReconcileStorePurchases::class)->due();
        $this->assertSame($this->seconds('basic'), $this->quota());
        $this->assertSame(2, Subscription::count());

        // Jika Google tetap diam sampai sehari, langganannya berakhir.
        $this->travelTo('2026-05-11 08:01:00');
        app(SubscriptionLifecycle::class)->rollOverDue();
        $this->assertSame(0, Subscription::whereIn('status', SubscriptionStatus::running())->count());
        Event::assertDispatched(SubscriptionEnded::class, 1);
    }

    public function test_a_failed_renewal_keeps_access_until_the_grace_period_ends(): void
    {
        $this->buy();
        $this->submit();
        $this->travelTo('2026-04-10 08:01:00');
        $this->buy(until: '2026-04-13T08:00:00Z', state: 'IN_GRACE_PERIOD');
        $this->notify(type: 6);

        $row = Subscription::sole();
        $this->assertSame(SubscriptionStatus::PastDue, $row->status);
        $this->assertTrue(app(EntitlementGate::class)->allows($this->user, Feature::PremiumLessons));
        $this->assertSame($this->seconds('basic'), $this->quota());
        Event::assertDispatched(SubscriptionPastDue::class, 1);

        $this->travelTo('2026-04-13 08:01:00');
        $this->buy(until: '2026-04-13T08:00:00Z', state: 'ON_HOLD');
        $this->notify(type: 5);
        $this->app->forgetScopedInstances();
        $this->assertSame(SubscriptionStatus::Expired, $row->refresh()->status);
        $this->assertFalse(app(EntitlementGate::class)->allows($this->user, Feature::PremiumLessons));

        // Pembayarannya diperbaiki seminggu kemudian.
        $this->travelTo('2026-04-20 08:00:00');
        $this->buy(until: '2026-05-20T08:00:00Z', order: 'GPA.1..1');
        $this->notify(type: 1);
        $this->assertSame($this->seconds('basic'), $this->quota());
        $this->assertSame(2, Subscription::count());
    }

    public function test_a_cancellation_in_google_play_keeps_access_until_the_end(): void
    {
        $this->buy();
        $this->submit();
        $this->buy(state: 'CANCELED');
        $this->notify(type: 3);
        $this->getJson('/api/v1/subscription/current')->assertJson(['data' => ['is_paid' => true, 'is_canceled' => true, 'is_auto_renewing' => false]]);
        Event::assertDispatched(SubscriptionCanceled::class, 1);

        // Berubah pikiran sebelum berakhir.
        $this->buy();
        $this->notify(type: 7);
        $this->getJson('/api/v1/subscription/current')->assertJson(['data' => ['is_canceled' => false, 'is_auto_renewing' => true]]);

        $this->buy(state: 'CANCELED');
        $this->notify(type: 3);
        $this->travelTo('2026-04-10 08:00:30');
        app(SubscriptionLifecycle::class)->rollOverDue();
        $this->assertSame(SubscriptionStatus::Canceled, Subscription::sole()->status);
        $this->assertSame(1, Subscription::count());
    }

    public function test_an_upgrade_replaces_the_plan_at_once(): void
    {
        $this->buy();
        $this->submit();
        $this->travelTo('2026-03-20 08:00:00');
        $this->buy('pro', 'T2', '2026-04-23T08:00:00Z', 'GPA.2', extra: ['linkedPurchaseToken' => 'T1']);
        $this->submit('T2')->assertOk()->assertJsonPath('data.plan_code', 'pro');
        $this->assertSame($this->seconds('pro'), $this->quota());

        // Token lama berakhir; itu tidak boleh menutup paket yang baru.
        $this->buy(until: '2026-03-20T08:00:00Z', state: 'EXPIRED');
        $this->notify(type: 13);
        $this->assertSame('pro', $this->getJson('/api/v1/subscription/current')->json('data.plan.code'));
        $this->assertSame(['T1', 'T2'], $this->google->acknowledged);
        Event::assertNotDispatched(SubscriptionEnded::class);
    }

    public function test_a_downgrade_waits_for_the_next_renewal(): void
    {
        $this->buy('pro');
        $this->submit();
        app(QuotaLedger::class)->adjust($this->user, -600, 'used', $this->user, 'k');
        $left = $this->quota();

        // Token baru untuk produk lama, dan pesanan nol rupiah, tidak boleh mengisi ulang kuota.
        $this->google->buy('T2', $this->user->public_id, 'pro', '2026-04-10T08:00:00Z', 'GPA.2', extra: [
            'linkedPurchaseToken' => 'T1',
            'lineItems' => [FakeGoogle::item('pro', '2026-04-10T08:00:00Z', 'GPA.2', false), FakeGoogle::item('basic', null, null)],
        ]);
        $this->submit('T2')->assertOk();
        $this->buy('pro', until: '2026-03-10T08:00:00Z', state: 'EXPIRED');
        $this->notify(type: 13);
        $this->assertSame($left, $this->quota());
        $this->getJson('/api/v1/subscription/current')->assertJson(['data' => ['plan' => ['code' => 'pro'], 'is_auto_renewing' => true, 'renews_as' => ['code' => 'basic']]]);

        $this->travelTo('2026-04-10 08:00:10');
        $this->google->purchases['T2']['lineItems'] = [FakeGoogle::item('pro', '2026-04-10T08:00:00Z', 'GPA.2', false), FakeGoogle::item('basic', '2026-05-10T08:00:00Z', 'GPA.2..0')];
        $this->notify('T2');
        $this->assertSame($this->seconds('basic'), $this->quota());
        $this->getJson('/api/v1/subscription/current')->assertJson(['data' => ['plan' => ['code' => 'basic'], 'renews_as' => null]]);
    }

    public function test_a_refund_closes_the_plan(): void
    {
        $this->buy();
        $this->submit();
        $this->buy(until: '2026-03-10T08:00:00Z', state: 'EXPIRED');
        $this->postJson('/api/v1/webhooks/google-play', $this->google->message(['voidedPurchaseNotification' => ['purchaseToken' => 'T1', 'orderId' => 'GPA.1', 'productType' => 1, 'refundType' => 1]]), ['Authorization' => 'Bearer '.$this->google->token()])->assertOk();
        $this->assertSame(SubscriptionStatus::Refunded, Subscription::sole()->status);
        $this->assertFalse(app(EntitlementGate::class)->allows($this->user, Feature::PremiumLessons));
    }

    public function test_web_and_store_plans_do_not_mix(): void
    {
        // Paket web sedang berjalan: pembelian di store tidak dipakai dan tidak di-acknowledge, jadi uangnya kembali.
        $period = app(PlanPurchases::class)->start($this->user->id, SubscriptionPlan::current('basic')->id);
        $this->getJson(self::URL)->assertJsonPath('data.blocked_by', 'web');
        $this->buy('pro');
        $this->submit()->assertConflict()->assertJsonPath('error.code', 'already_subscribed');
        $this->assertSame([], $this->google->acknowledged);
        $this->assertSame('conflict', StoreTransaction::sole()->problem);
        $this->assertSame('basic', $this->getJson('/api/v1/subscription/current')->json('data.plan.code'));

        // Paket store sedang berjalan: web tidak menjual apa pun.
        app(PlanPurchases::class)->refund($period->subscriptionId);
        $this->submit()->assertOk();
        $this->postJson('/api/v1/subscription/checkout', ['plan' => 'premium'], ['Idempotency-Key' => (string) str()->uuid()]);
        $this->postJson('/api/v1/subscription/cancel')->assertConflict()->assertJsonPath('error.code', 'managed_by_store');
        $this->actingAs($this->user, 'web')->get('/billing/checkout/premium')->assertRedirect('/billing');
        $this->actingAs($this->user, 'web')->get('/billing')->assertOk();
        $this->assertSame([null], array_values(array_unique(app(SubscriptionLifecycle::class)->options($this->user))));

        // Tagihan web yang telanjur dibayar menunggu sampai langganan store berakhir, dan ikut bergeser saat diperpanjang.
        Sanctum::actingAs($this->user);
        app(PlanPurchases::class)->start($this->user->id, SubscriptionPlan::current('premium')->id);
        $this->assertSame('2026-04-10T08:00:00Z', $this->getJson('/api/v1/subscription/current')->json('data.next.starts_at'));
        $this->travelTo('2026-04-10 07:00:00');
        $this->buy('pro', until: '2026-05-10T08:00:00Z', order: 'GPA.1..0');
        $this->notify();
        $this->assertSame('2026-05-10T08:00:00Z', $this->getJson('/api/v1/subscription/current')->json('data.next.starts_at'));
    }

    public function test_a_suspended_plan_stays_closed_and_a_paid_month_is_not_lost(): void
    {
        $this->buy();
        $this->submit();
        $admin = User::factory()->withRole(RoleCode::SuperAdmin)->create();
        app(SubscriptionLifecycle::class)->suspend(Subscription::sole(), true, 'check', $admin);
        $this->getJson(self::URL)->assertJsonPath('data.blocked_by', 'suspended');

        $this->travelTo('2026-04-10 07:59:00');
        $this->buy(until: '2026-05-10T08:00:00Z', order: 'GPA.1..0');
        $this->notify();
        $this->assertSame(SubscriptionStatus::Suspended, Subscription::sole()->status);

        app(SubscriptionLifecycle::class)->suspend(Subscription::sole(), false, 'ok', $admin);
        $this->buy(until: '2026-05-10T08:00:00Z', order: 'GPA.1..0');
        app(ReconcileStorePurchases::class)->open();
        $this->assertSame($this->seconds('basic'), $this->quota());
        $this->assertSame('2026-05-10T08:00:00Z', $this->getJson('/api/v1/subscription/current')->json('data.ends_at'));
    }

    public function test_only_google_can_send_notifications(): void
    {
        Queue::fake();
        $url = '/api/v1/webhooks/google-play';
        $body = $this->google->message(['subscriptionNotification' => ['version' => '1.0', 'notificationType' => 4, 'purchaseToken' => 'T1']]);
        $this->postJson($url, $body)->assertForbidden();

        foreach ([['aud' => 'https://other.test'], ['email' => 'someone@example.test'], ['email_verified' => false], ['iss' => 'https://evil.test'], ['exp' => time() - 7200, 'iat' => time() - 9000]] as $claims) {
            $this->postJson($url, $body, ['Authorization' => 'Bearer '.$this->google->token($claims)])->assertForbidden();
        }

        Queue::assertNothingPushed();
        $this->postJson($url, $body, ['Authorization' => 'Bearer '.$this->google->token()])->assertOk();
        Queue::assertPushed(ProcessStoreWebhook::class, 1);
        $this->assertStringNotContainsString('"T1"', (string) DB::table('payment_webhook_events')->value('payload'));

        // Pesan uji, produk sekali beli, dan aplikasi lain dijawab tanpa diproses.
        foreach ([['testNotification' => ['version' => '1.0']], ['voidedPurchaseNotification' => ['purchaseToken' => 'X', 'productType' => 2]], ['packageName' => 'com.other', 'subscriptionNotification' => ['purchaseToken' => 'X', 'notificationType' => 4]]] as $data) {
            $this->postJson($url, $this->google->message($data), ['Authorization' => 'Bearer '.$this->google->token()])->assertOk();
        }

        Queue::assertPushed(ProcessStoreWebhook::class, 1);
    }

    public function test_an_outage_is_reported_and_an_acknowledgement_is_tried_again(): void
    {
        $this->buy();
        $this->google->isDown = true;
        $this->submit()->assertServiceUnavailable()->assertJsonPath('error.code', 'provider_unavailable');
        $this->google->isDown = false;
        $this->submit()->assertOk();

        StoreTransaction::query()->update(['acknowledged_at' => null]);
        $this->google->acknowledged = [];
        app(ReconcileStorePurchases::class)->unfinished();
        $this->assertSame(['T1'], $this->google->acknowledged);
        $this->assertNotNull(StoreTransaction::sole()->acknowledged_at);
    }

    public function test_without_credentials_nothing_can_be_bought(): void
    {
        config(['payment.google.service_account' => null]);
        $this->getJson(self::URL)->assertOk()->assertJsonPath('data.is_configured', false);
        $this->submit()->assertServiceUnavailable()->assertJsonPath('error.code', 'store_not_configured');
        app(ReconcileStorePurchases::class)->open();
    }

    public function test_a_resubscription_from_google_play_finds_its_owner(): void
    {
        $this->buy();
        $this->submit();
        $this->travelTo('2026-06-01 08:00:00');
        app(SubscriptionLifecycle::class)->rollOverDue();
        $this->buy(token: 'T9', until: '2026-07-01T08:00:00Z', order: 'GPA.9', extra: [
            'externalAccountIdentifiers' => [],
            'outOfAppPurchaseContext' => ['expiredPurchaseToken' => 'T1', 'expiredExternalAccountIdentifiers' => ['obfuscatedExternalAccountId' => $this->user->public_id]],
        ]);
        $this->notify('T9', 4);
        $this->getJson('/api/v1/subscription/current')->assertJson(['data' => ['is_paid' => true, 'source' => 'google']]);
        $this->assertSame($this->seconds('basic'), $this->quota());
    }
}
