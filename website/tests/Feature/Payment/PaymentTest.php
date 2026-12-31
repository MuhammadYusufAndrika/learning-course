<?php

namespace Tests\Feature\Payment;

use App\Models\User;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Payment\Actions\DecideRefund;
use App\Modules\Payment\Actions\ReconcilePayments;
use App\Modules\Payment\Actions\RequestRefund;
use App\Modules\Payment\Enums\PaymentProblem;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Enums\RefundStatus;
use App\Modules\Payment\Events\PaymentFailed;
use App\Modules\Payment\Events\PaymentNeedsReview;
use App\Modules\Payment\Events\PaymentRefunded;
use App\Modules\Payment\Events\PaymentSucceeded;
use App\Modules\Payment\Jobs\ProcessWebhook;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Payment\Models\PaymentWebhookEvent;
use App\Modules\Payment\Models\Refund;
use App\Modules\Subscription\Actions\RevisePlan;
use App\Modules\Subscription\Contracts\AiQuota;
use App\Modules\Subscription\Enums\SubscriptionStatus;
use App\Modules\Subscription\Models\Subscription;
use App\Modules\Subscription\Services\QuotaLedger;
use App\Support\Api\ApiException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\FakeMidtrans;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private FakeMidtrans $midtrans;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10 08:00:00');
        $this->midtrans = new FakeMidtrans;
        $this->user = User::factory()->withRole(RoleCode::Student)->create();
        Sanctum::actingAs($this->user);
        Event::fake([PaymentSucceeded::class, PaymentFailed::class, PaymentRefunded::class, PaymentNeedsReview::class]);
    }

    /** @param array<string, mixed> $extra */
    private function checkout(string $plan = 'basic', ?string $key = null, array $extra = []): TestResponse
    {
        return $this->postJson('/api/v1/subscription/checkout', ['plan' => $plan, ...$extra], ['Idempotency-Key' => $key ?? (string) Str::uuid()]);
    }

    private function bill(string $plan = 'basic'): PaymentTransaction
    {
        return PaymentTransaction::where('public_id', $this->checkout($plan)->assertCreated()->json('data.id'))->firstOrFail();
    }

    /** @param array<string, mixed> $extra */
    private function notify(PaymentTransaction $bill, string $status, array $extra = []): TestResponse
    {
        $this->midtrans->set($bill->order_id, $status, $bill->amount, $extra);

        return $this->postJson('/api/v1/webhooks/midtrans', $this->midtrans->notification($bill->order_id));
    }

    private function paid(string $plan = 'basic', string $method = 'qris'): PaymentTransaction
    {
        $bill = $this->bill($plan);
        $this->notify($bill, 'settlement', ['payment_type' => $method])->assertOk();

        return $bill->refresh();
    }

    private function available(): int
    {
        return app(AiQuota::class)->summary($this->user)->available();
    }

    public function test_checkout_uses_the_price_from_the_server(): void
    {
        $response = $this->checkout('pro', extra: ['amount' => 1, 'price' => 1])->assertCreated()
            ->assertJsonPath('data.amount', 99_000)->assertJsonPath('data.status', 'pending')->assertJsonPath('data.kind', 'new');
        $bill = PaymentTransaction::firstOrFail();
        $this->assertSame($bill->checkout_url, $response->json('data.checkout_url'));

        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Basic '.base64_encode(FakeMidtrans::KEY.':'))
            && $request['transaction_details'] === ['order_id' => $bill->order_id, 'gross_amount' => 99_000]
            && $request['item_details'][0]['price'] === 99_000
            && $request['expiry'] === ['start_time' => '2026-03-10 15:00:00 +0700', 'duration' => 24, 'unit' => 'hour']
            && $request['callbacks']['finish'] === route('billing.payments.show', $bill));
        $this->assertLessThanOrEqual(50, strlen($bill->order_id));

        // Belum ada yang aktif sebelum pembayarannya terbukti.
        $this->assertSame(0, Subscription::count());
        $this->assertSame(300, $this->available());
    }

    public function test_repeating_a_checkout_does_not_create_a_second_bill(): void
    {
        $key = (string) Str::uuid();
        $first = $this->checkout(key: $key)->assertCreated()->json('data.id');
        $this->checkout(key: $key)->assertCreated()->assertJsonPath('data.id', $first);
        $this->checkout()->assertCreated()->assertJsonPath('data.id', $first);
        $this->postJson('/api/v1/payments/checkout', ['payment_id' => $first], ['Idempotency-Key' => (string) Str::uuid()])->assertCreated()->assertJsonPath('data.id', $first);
        Http::assertSentCount(1);

        $this->travel(1)->minutes();
        $this->checkout('pro', $key)->assertStatus(409)->assertJsonPath('error.code', 'idempotency_key_reused');
        $this->postJson('/api/v1/subscription/checkout', ['plan' => 'basic'])->assertStatus(422);
        $this->checkout('free')->assertNotFound()->assertJsonPath('error.code', 'plan_unavailable');

        // Harga yang berubah tidak boleh memakai tagihan lama.
        app(RevisePlan::class)->handle('basic', ['price' => 59_000]);
        $this->checkout()->assertCreated()->assertJsonPath('data.amount', 59_000);
    }

    public function test_nothing_is_charged_when_the_gateway_is_missing_or_down(): void
    {
        config(['payment.midtrans.server_key' => null]);
        $this->checkout()->assertStatus(503)->assertJsonPath('error.code', 'payment_unavailable');
        $this->assertSame(0, PaymentTransaction::count());
        $this->postJson('/api/v1/webhooks/midtrans', ['order_id' => 'x', 'status_code' => '200', 'gross_amount' => '1.00', 'signature_key' => hash('sha512', 'x2001.00')])->assertForbidden();

        config(['payment.midtrans.server_key' => FakeMidtrans::KEY]);
        $this->midtrans->isDown = true;
        $this->checkout()->assertStatus(503);
        $this->assertSame(PaymentStatus::Failed, PaymentTransaction::firstOrFail()->status);

        $this->midtrans->isDown = false;
        $this->postJson('/api/v1/payments/checkout', ['payment_id' => PaymentTransaction::firstOrFail()->public_id], ['Idempotency-Key' => (string) Str::uuid()])
            ->assertCreated()->assertJsonPath('data.status', 'pending');
    }

    public function test_a_valid_payment_activates_the_plan_exactly_once(): void
    {
        $bill = $this->bill('pro');
        $this->notify($bill, 'pending')->assertOk();
        $this->assertSame(0, Subscription::count());

        $this->notify($bill, 'capture', ['payment_type' => 'credit_card'])->assertOk();
        $payload = $this->midtrans->notification($bill->order_id);

        foreach (range(1, 3) as $ignored) {
            $this->postJson('/api/v1/webhooks/midtrans', $payload)->assertOk();
        }

        // Kartu mengirim `settlement` setelah `capture`, dan `pending` bisa datang terlambat.
        $this->notify($bill, 'settlement', ['payment_type' => 'credit_card'])->assertOk();
        $this->notify($bill, 'pending', ['transaction_id' => 'late'])->assertOk();
        $this->postJson("/api/v1/payments/{$bill->public_id}/verify")->assertOk()->assertJsonPath('data.status', 'paid');

        $bill->refresh();
        $this->assertSame([PaymentStatus::Paid, 'credit_card', '2026-03-10 08:02:00'], [$bill->status, $bill->method, $bill->paid_at?->toDateTimeString()]);
        $this->assertSame(1, Subscription::count());
        $this->assertSame($bill->subscription_id, Subscription::firstOrFail()->id);
        $this->assertSame(4500, $this->available());
        $this->assertSame(['pending', 'capture', 'settlement', 'pending'], PaymentWebhookEvent::orderBy('id')->pluck('event')->all());
        $this->assertSame(['processed'], PaymentWebhookEvent::distinct()->pluck('status')->all());
        Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
        $this->getJson('/api/v1/subscription/current')->assertJsonPath('data.plan.code', 'pro')->assertJsonPath('data.status', 'active');
        $this->getJson('/api/v1/payments')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.checkout_url', null);
    }

    public function test_a_forged_notification_is_refused(): void
    {
        $bill = $this->bill();
        $this->midtrans->set($bill->order_id, 'settlement', $bill->amount);
        $payload = $this->midtrans->notification($bill->order_id);

        foreach ([['signature_key' => str_repeat('0', 128)], ['gross_amount' => '1.00'], ['order_id' => 'GC-other'], ['signature_key' => null]] as $change) {
            $this->postJson('/api/v1/webhooks/midtrans', [...$payload, ...$change])->assertForbidden();
        }

        $this->assertSame(0, PaymentWebhookEvent::count() + Subscription::count());
    }

    public function test_the_gateway_decides_and_not_the_notification(): void
    {
        $bill = $this->bill();
        $this->midtrans->set($bill->order_id, 'settlement', $bill->amount);
        $payload = $this->midtrans->notification($bill->order_id);
        $this->midtrans->set($bill->order_id, 'pending', $bill->amount);

        $this->postJson('/api/v1/webhooks/midtrans', $payload)->assertOk();
        $this->assertSame([0, PaymentStatus::Pending], [Subscription::count(), $bill->refresh()->status]);
    }

    public function test_a_different_amount_is_flagged_and_activates_nothing(): void
    {
        $bill = $this->bill('premium');
        $this->midtrans->set($bill->order_id, 'settlement', 1000);
        $this->postJson('/api/v1/webhooks/midtrans', $this->midtrans->notification($bill->order_id))->assertOk();
        $this->postJson("/api/v1/payments/{$bill->public_id}/verify")->assertOk();

        $this->assertSame([PaymentStatus::Pending, PaymentProblem::Mismatch, 0], [$bill->refresh()->status, $bill->problem, Subscription::count()]);
        Event::assertDispatchedTimes(PaymentNeedsReview::class, 1);
    }

    /** @return iterable<string, array{string, array<string, string>, PaymentStatus}> */
    public static function failures(): iterable
    {
        yield 'denied' => ['deny', ['fraud_status' => 'deny'], PaymentStatus::Failed];
        yield 'canceled' => ['cancel', [], PaymentStatus::Canceled];
        yield 'expired' => ['expire', [], PaymentStatus::Expired];
        yield 'failed' => ['failure', [], PaymentStatus::Failed];
        yield 'capture denied by fraud check' => ['capture', ['fraud_status' => 'deny'], PaymentStatus::Failed];
    }

    /** @param array<string, string> $extra */
    #[DataProvider('failures')]
    public function test_a_failed_payment_does_not_activate_the_plan(string $status, array $extra, PaymentStatus $expected): void
    {
        $bill = $this->bill();
        $this->notify($bill, $status, $extra)->assertOk();
        $this->assertSame([$expected, 0, 300], [$bill->refresh()->status, Subscription::count(), $this->available()]);
        Event::assertDispatchedTimes(PaymentFailed::class, 1);

        // Uang yang akhirnya masuk untuk tagihan yang sama tetap dihargai.
        $this->notify($bill, 'settlement')->assertOk();
        $this->assertSame([PaymentStatus::Paid, 1], [$bill->refresh()->status, Subscription::count()]);
    }

    public function test_a_held_card_waits_for_finance(): void
    {
        $bill = $this->bill();
        $this->notify($bill, 'capture', ['fraud_status' => 'challenge'])->assertOk();
        $this->assertSame([PaymentStatus::Pending, PaymentProblem::Challenge, 0], [$bill->refresh()->status, $bill->problem, Subscription::count()]);
        $this->notify($bill, 'capture')->assertOk();
        $this->assertSame([PaymentStatus::Paid, null, 1], [$bill->refresh()->status, $bill->problem, Subscription::count()]);
    }

    public function test_two_paid_bills_both_count(): void
    {
        $basic = $this->bill('basic');
        $pro = $this->bill('pro');
        $this->notify($pro, 'settlement');
        $this->notify($basic, 'settlement');

        // Paket yang lebih rendah menunggu giliran, jadi tidak ada uang yang hilang.
        $this->assertSame(['pro', 'basic'], Subscription::with('plan')->orderBy('id')->get()->map(fn (Subscription $row) => $row->plan->code)->all());
        $this->assertSame([SubscriptionStatus::Active, SubscriptionStatus::Pending], Subscription::orderBy('id')->get()->pluck('status')->all());
        $this->assertSame('downgrade', $basic->refresh()->kind->value);
        $this->checkout('basic')->assertStatus(409)->assertJsonPath('error.code', 'already_subscribed');
    }

    public function test_a_notification_is_kept_and_retried_while_the_gateway_is_down(): void
    {
        Queue::fake();
        $bill = $this->bill();
        $this->notify($bill, 'settlement')->assertOk();
        $event = PaymentWebhookEvent::firstOrFail();
        Queue::assertPushed(ProcessWebhook::class, 1);

        // Pengiriman ulang sebelum diproses masuk antrean lagi; setelah diproses tidak.
        $this->postJson('/api/v1/webhooks/midtrans', $this->midtrans->notification($bill->order_id))->assertOk();
        Queue::assertPushed(ProcessWebhook::class, 2);

        $this->midtrans->isDown = true;
        $job = new ProcessWebhook($event->id);
        $job->failed(rescue(fn () => app()->call($job->handle(...)), fn ($e) => $e, false));
        $this->assertSame(['failed', 1], [$event->refresh()->status, $event->attempts]);

        $this->midtrans->isDown = false;
        app()->call($job->handle(...));
        app()->call($job->handle(...));
        $this->assertSame(['processed', 2, 1], [$event->refresh()->status, $event->attempts, Subscription::count()]);
    }

    public function test_an_unknown_order_is_stored_and_ignored(): void
    {
        $this->midtrans->set('payment_notif_test_1', 'settlement', 10_000);
        $this->postJson('/api/v1/webhooks/midtrans', $this->midtrans->notification('payment_notif_test_1'))->assertOk();
        $this->assertSame('ignored', PaymentWebhookEvent::firstOrFail()->status);
    }

    public function test_reconciliation_finds_payments_without_a_notification(): void
    {
        $paid = $this->bill('basic');
        $abandoned = $this->bill('pro');
        $this->midtrans->set($paid->order_id, 'settlement', $paid->amount);
        app(ReconcilePayments::class)->pending();
        $this->assertSame(PaymentStatus::Pending, $paid->refresh()->status);

        $this->travel(16)->minutes();
        app(ReconcilePayments::class)->pending();
        $this->assertSame([PaymentStatus::Paid, PaymentStatus::Pending], [$paid->refresh()->status, $abandoned->refresh()->status]);

        $this->travel(24)->hours();
        app(ReconcilePayments::class)->pending();
        $this->assertSame(PaymentStatus::Expired, $abandoned->refresh()->status);

        // Dibayar pada detik terakhir, dan pemberitahuannya hilang.
        $this->midtrans->set($abandoned->order_id, 'settlement', $abandoned->amount);
        app(ReconcilePayments::class)->recent();
        $this->assertSame(PaymentStatus::Paid, $abandoned->refresh()->status);
    }

    public function test_a_full_refund_ends_the_plan(): void
    {
        $bill = $this->paid();
        $admin = User::factory()->create();
        $refund = app(RequestRefund::class)->handle($bill, 49_000, 'Salah beli', $admin);
        $this->assertSame([PaymentStatus::Paid, 0], [$bill->refresh()->status, $bill->refundable()]);

        $this->assertTrue(app(DecideRefund::class)->approve($refund, $admin));
        $this->assertSame([PaymentStatus::Refunded, 49_000], [$bill->refresh()->status, $bill->refunded_amount]);
        $this->assertSame([SubscriptionStatus::Refunded, 300], [Subscription::firstOrFail()->status, $this->available()]);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), "/{$bill->order_id}/refund") && $request['refund_key'] === $refund->refund_key && $request['amount'] === 49_000);

        // Midtrans mengirim pemberitahuan untuk refund yang sama, kadang dua kali.
        $extra = ['refunds' => [['refund_key' => $refund->refund_key, 'refund_amount' => '49000.00']], 'refund_amount' => '49000.00'];
        $this->notify($bill, 'refund', $extra)->assertOk();
        $this->notify($bill, 'refund', [...$extra, 'status_code' => '202'])->assertOk();
        $this->assertSame([1, 49_000], [Refund::count(), $bill->refresh()->refunded_amount]);
        Event::assertDispatchedTimes(PaymentRefunded::class, 1);
        $this->assertSame([], app(QuotaLedger::class)->mismatches());
    }

    public function test_a_partial_refund_keeps_access(): void
    {
        $bill = $this->paid();
        $admin = User::factory()->create();
        app(DecideRefund::class)->approve(app(RequestRefund::class)->handle($bill, 10_000, 'Kompensasi', $admin), $admin);
        $this->assertSame([PaymentStatus::PartiallyRefunded, 39_000, 1800], [$bill->refresh()->status, $bill->refundable(), $this->available()]);

        try {
            app(RequestRefund::class)->handle($bill, 39_001, 'Terlalu banyak', $admin);
            $this->fail('The refund should be refused.');
        } catch (ValidationException) {
        }

        // Sisanya dikembalikan dari dashboard Midtrans, bukan dari aplikasi ini.
        $this->notify($bill, 'refund', ['refunds' => [['refund_key' => 'dashboard-1', 'refund_amount' => '39000.00']]])->assertOk();
        $this->assertSame([PaymentStatus::Refunded, 300], [$bill->refresh()->status, $this->available()]);
    }

    public function test_a_refused_refund_can_be_tried_again(): void
    {
        $bill = $this->paid();
        $admin = User::factory()->create();
        $refund = app(RequestRefund::class)->handle($bill, 49_000, 'Salah beli', $admin);
        $this->midtrans->refundAnswer = ['status_code' => '412', 'status_message' => 'Merchant cannot modify the status of the transaction'];
        $this->assertFalse(app(DecideRefund::class)->approve($refund, $admin));
        $this->assertSame([RefundStatus::Failed, PaymentStatus::Paid, 1800], [$refund->refresh()->status, $bill->refresh()->status, $this->available()]);
        $this->assertStringContainsString('cannot modify', (string) $refund->error);

        $this->midtrans->refundAnswer = null;
        $this->assertTrue(app(DecideRefund::class)->approve($refund, $admin));
        $this->assertSame(RefundStatus::Completed, $refund->refresh()->status);
        $this->expectExceptionObject(new ApiException('refund_already_decided', 409, 'This refund has already been decided. Reload the page.'));
        app(DecideRefund::class)->reject($refund, $admin);
    }

    public function test_a_virtual_account_is_refunded_by_hand(): void
    {
        $bill = $this->paid(method: 'bank_transfer');
        $admin = User::factory()->create();
        $refund = app(RequestRefund::class)->handle($bill, 49_000, 'Salah beli', $admin);

        try {
            app(DecideRefund::class)->approve($refund, $admin);
            $this->fail('A bank transfer cannot be refunded through the gateway.');
        } catch (ApiException $e) {
            $this->assertSame('refund_not_supported', $e->errorCode);
        }

        app(DecideRefund::class)->completeManually($refund, $admin);
        $this->assertSame([RefundStatus::Completed, true, PaymentStatus::Refunded], [$refund->refresh()->status, $refund->is_manual, $bill->refresh()->status]);
        Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/refund'));
    }

    public function test_payments_are_private(): void
    {
        $bill = $this->bill();
        Sanctum::actingAs(User::factory()->withRole(RoleCode::Student)->create());
        $this->getJson("/api/v1/payments/{$bill->public_id}")->assertNotFound();
        $this->postJson("/api/v1/payments/{$bill->public_id}/verify")->assertNotFound();
        $this->postJson('/api/v1/payments/checkout', ['payment_id' => $bill->public_id], ['Idempotency-Key' => (string) Str::uuid()])->assertNotFound();
        $this->getJson('/api/v1/payments')->assertOk()->assertJsonCount(0, 'data');
    }
}
