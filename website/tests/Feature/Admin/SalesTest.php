<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Administration\Models\AuditLog;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Payment\Actions\StartCheckout;
use App\Modules\Payment\Actions\SyncPayment;
use App\Modules\Payment\Enums\PaymentProblem;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Enums\RefundStatus;
use App\Modules\Payment\Jobs\ProcessWebhook;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Payment\Models\PaymentWebhookEvent;
use App\Modules\Payment\Models\Refund;
use App\Modules\Payment\Models\StoreProduct;
use App\Modules\Subscription\Contracts\AiQuota;
use App\Modules\Subscription\Enums\Feature;
use App\Modules\Subscription\Enums\SubscriptionStatus;
use App\Modules\Subscription\Models\Subscription;
use App\Modules\Subscription\Models\SubscriptionPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\FakeMidtrans;
use Tests\TestCase;

class SalesTest extends TestCase
{
    use RefreshDatabase;

    private FakeMidtrans $midtrans;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10 08:00:00');
        $this->midtrans = new FakeMidtrans;
    }

    private function admin(RoleCode $role = RoleCode::SuperAdmin): User
    {
        $user = User::factory()->withTwoFactor()->withRole($role)->create();
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);

        return $user;
    }

    /** @param array<string, mixed> $user */
    private function bill(string $plan = 'basic', array $user = []): PaymentTransaction
    {
        $buyer = User::factory()->withRole(RoleCode::Student)->create($user);

        return app(StartCheckout::class)->handle($buyer, $plan, (string) Str::uuid())->refresh();
    }

    /** @param array<string, mixed> $user */
    private function paid(string $plan = 'basic', string $method = 'qris', array $user = []): PaymentTransaction
    {
        $bill = $this->bill($plan, $user);
        $this->midtrans->set($bill->order_id, 'settlement', $bill->amount, ['payment_type' => $method]);
        app(SyncPayment::class)->handle($bill);

        return $bill->refresh();
    }

    /** @param array<string, mixed> $changes */
    private function plan(array $changes = []): array
    {
        return array_replace_recursive([
            'name' => 'Basic',
            'price' => 59000,
            'quota_minutes' => 60,
            'is_active' => true,
            'features' => SubscriptionPlan::where('code', 'basic')->orderByDesc('version')->firstOrFail()->featureValues(),
        ], $changes);
    }

    private function basic(): SubscriptionPlan
    {
        return SubscriptionPlan::where('code', 'basic')->orderByDesc('version')->firstOrFail();
    }

    /** @return iterable<string, array{RoleCode, array<string, int>}> */
    public static function access(): iterable
    {
        $all = fn (int $plans, int $subscriptions, int $transactions, int $export) => [
            '/admin/plans' => $plans, '/admin/plans/create' => $plans, '/admin/plans/basic/edit' => $plans,
            '/admin/subscriptions' => $subscriptions, '/admin/transactions' => $transactions, '/admin/transactions/export' => $export,
        ];

        yield 'student' => [RoleCode::Student, $all(403, 403, 403, 403)];
        yield 'content' => [RoleCode::ContentAdmin, $all(403, 403, 403, 403)];
        yield 'support' => [RoleCode::SupportAdmin, $all(403, 200, 403, 403)];
        yield 'finance' => [RoleCode::FinanceAdmin, $all(403, 200, 200, 200)];
        yield 'super' => [RoleCode::SuperAdmin, $all(200, 200, 200, 200)];
    }

    /** @param array<string, int> $expected */
    #[DataProvider('access')]
    public function test_each_role_reaches_only_its_sales_pages(RoleCode $role, array $expected): void
    {
        $this->admin($role);

        foreach ($expected as $path => $status) {
            $this->assertSame($status, $this->get($path)->getStatusCode(), $path);
        }
    }

    public function test_a_new_price_only_counts_for_new_purchases(): void
    {
        $old = $this->basic();
        $running = Subscription::findOrFail($this->paid()->subscription_id);
        $this->admin();

        $this->put('/admin/plans/basic', $this->plan(['price' => $old->price + 10000, 'features' => [Feature::ExerciseDailyLimit->value => 25]]))
            ->assertSessionHasNoErrors()->assertRedirect('/admin/plans');

        $new = $this->basic();
        $this->assertSame([$old->version + 1, $old->price + 10000, true], [$new->version, $new->price, $new->is_active]);
        $this->assertSame(25, $new->featureValues()[Feature::ExerciseDailyLimit->value]);
        $this->assertFalse($old->refresh()->is_active);
        $this->assertSame($old->id, $running->refresh()->subscription_plan_id);
        $this->assertSame($old->price + 10000, $this->bill()->amount);
        $this->assertSame(1, AuditLog::where('action', 'plan.updated')->count());

        $this->get('/admin/plans/basic/edit')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/plans/edit')->where('plan.price', $old->price + 10000)->has('versions', $new->version)->has('features', count(Feature::cases())));
        $this->get('/admin/plans')->assertInertia(fn (AssertableInertia $page) => $page->component('admin/plans/index')
            ->where('plans', fn ($plans) => collect($plans)->firstWhere('code', 'basic')['subscribers'] === 1));
    }

    public function test_saving_a_plan_without_changes_makes_no_version(): void
    {
        $plan = $this->basic();
        $this->admin();

        $this->put('/admin/plans/basic', $this->plan(['name' => $plan->name, 'price' => $plan->price, 'quota_minutes' => intdiv($plan->ai_quota_seconds, 60)]))->assertSessionHasNoErrors();

        $this->assertSame([$plan->id, $plan->version], [$this->basic()->id, $this->basic()->version]);
        $this->assertSame(0, AuditLog::where('action', 'plan.updated')->count());
    }

    public function test_an_empty_limit_means_no_limit_and_wrong_values_are_refused(): void
    {
        $this->admin();

        $this->put('/admin/plans/basic', $this->plan(['features' => [Feature::ExerciseDailyLimit->value => '']]))->assertSessionHasNoErrors();
        $this->assertNull($this->basic()->featureValues()[Feature::ExerciseDailyLimit->value]);

        $this->put('/admin/plans/basic', $this->plan(['price' => 0, 'quota_minutes' => -1, 'features' => [Feature::ExerciseDailyLimit->value => 'x']]))
            ->assertSessionHasErrors(['price', 'quota_minutes', 'features.'.Feature::ExerciseDailyLimit->value]);
        $this->put('/admin/plans/unknown', $this->plan())->assertNotFound();
    }

    public function test_the_free_plan_always_stays_free_and_available(): void
    {
        $this->admin();

        $this->put('/admin/plans/free', ['price' => 5000, 'is_active' => false, 'quota_minutes' => 10] + $this->plan())->assertSessionHasNoErrors();

        $free = SubscriptionPlan::where('code', 'free')->orderByDesc('version')->firstOrFail();
        $this->assertSame([0, true, 600], [$free->price, $free->is_active, $free->ai_quota_seconds]);
    }

    public function test_a_new_plan_can_be_created_and_taken_off_sale(): void
    {
        $this->admin();
        $plan = ['name' => 'Intensive', 'price' => 299000, 'quota_minutes' => 600];

        $this->post('/admin/plans', $this->plan(['code' => 'basic', ...$plan]))->assertSessionHasErrors('code');
        $this->post('/admin/plans', $this->plan(['code' => 'Not OK', ...$plan]))->assertSessionHasErrors('code');
        $this->post('/admin/plans', $this->plan(['code' => 'intensive', ...$plan]))->assertSessionHasNoErrors();
        $this->assertSame(299000, $this->bill('intensive')->amount);

        $this->put('/admin/plans/intensive', $this->plan([...$plan, 'is_active' => false]))->assertSessionHasNoErrors();
        $codes = array_column((array) $this->getJson('/api/v1/subscription/plans')->assertOk()->json('data'), 'code');
        $this->assertNotContains('intensive', $codes);
        $this->assertContains('basic', $codes);
    }

    public function test_a_plan_is_linked_to_its_google_play_product(): void
    {
        $this->admin();
        $version = $this->basic()->version;
        $same = fn (array $changes) => $this->plan(['name' => $this->basic()->name, 'price' => $this->basic()->price, 'quota_minutes' => intdiv($this->basic()->ai_quota_seconds, 60), ...$changes]);
        $this->put('/admin/plans/basic', $same(['google_product_id' => 'basic']))->assertSessionHasErrors('google_base_plan_id');
        $this->put('/admin/plans/basic', $same(['google_product_id' => 'Basic Plan', 'google_base_plan_id' => 'monthly']))->assertSessionHasErrors('google_product_id');
        $this->put('/admin/plans/basic', $same(['google_product_id' => 'basic', 'google_base_plan_id' => 'monthly']))->assertSessionHasNoErrors();
        $this->put('/admin/plans/basic', $same(['google_product_id' => 'basic2', 'google_base_plan_id' => 'monthly']))->assertSessionHasNoErrors();

        // Produk lama tetap dikenali untuk langganan yang masih memakainya, dan paketnya tidak menjadi versi baru.
        $this->assertSame(['basic' => false, 'basic2' => true], StoreProduct::orderBy('product_id')->get()->pluck('is_active', 'product_id')->all());
        $this->assertSame($version, $this->basic()->version);
        $this->assertSame(2, AuditLog::where('action', 'plan.updated')->count());
        $this->get('/admin/plans/basic/edit')->assertInertia(fn (AssertableInertia $page) => $page->where('plan.google', ['product_id' => 'basic2', 'base_plan_id' => 'monthly']));

        // Satu produk hanya untuk satu paket.
        $this->put('/admin/plans/pro', $this->plan(['google_product_id' => 'basic2', 'google_base_plan_id' => 'monthly']))->assertSessionHasErrors('google_product_id');
    }

    public function test_suspending_closes_the_paid_features_until_restored(): void
    {
        $bill = $this->paid();
        $subscription = Subscription::findOrFail($bill->subscription_id);
        $buyer = $bill->user()->firstOrFail();
        $paidSeconds = app(AiQuota::class)->summary($buyer)->available();
        $url = "/admin/subscriptions/{$subscription->public_id}";
        $this->admin(RoleCode::FinanceAdmin);
        $this->put("$url/status", ['suspended' => true, 'reason' => 'Chargeback'])->assertForbidden();
        $admin = $this->admin();

        $this->put("$url/status", ['suspended' => true])->assertSessionHasErrors('reason');
        $this->put("$url/status", ['suspended' => true, 'reason' => 'Chargeback'])->assertSessionHasNoErrors();
        $this->assertSame(SubscriptionStatus::Suspended, $subscription->refresh()->status);
        $this->assertLessThan($paidSeconds, app(AiQuota::class)->summary($buyer)->available());

        $this->get($url)->assertInertia(fn (AssertableInertia $page) => $page->component('admin/subscriptions/show')
            ->where('subscription.status', 'suspended')->where('payment.order_id', $bill->order_id)
            ->where('events', fn ($events) => collect($events)->contains(fn ($e) => $e['type'] === 'suspended' && $e['reason'] === 'Chargeback' && $e['actor'] === $admin->name)));

        $this->put("$url/status", ['suspended' => false, 'reason' => 'Solved'])->assertSessionHasNoErrors();
        $this->assertSame(SubscriptionStatus::Active, $subscription->refresh()->status);
        $this->assertSame($paidSeconds, app(AiQuota::class)->summary($buyer)->available());
        $this->assertSame(2, AuditLog::where('action', 'subscription.status_changed')->count());
    }

    public function test_support_sees_subscriptions_without_payments(): void
    {
        $bill = $this->paid(user: ['name' => 'Rina', 'email' => 'rina@example.com']);
        $this->paid('pro');
        $id = Subscription::findOrFail($bill->subscription_id)->public_id;
        $this->admin(RoleCode::SupportAdmin);

        $this->get("/admin/subscriptions/$id")->assertInertia(fn (AssertableInertia $page) => $page->where('payment', null));
        $this->get('/admin/subscriptions?search=rina')->assertInertia(fn (AssertableInertia $page) => $page->has('subscriptions.data', 1)->where('subscriptions.data.0.id', $id));
        $this->get('/admin/subscriptions?plan=pro')->assertInertia(fn (AssertableInertia $page) => $page->has('subscriptions.data', 1)->where('subscriptions.data.0.plan', 'Pro'));
        $this->get('/admin/subscriptions?status=expired')->assertInertia(fn (AssertableInertia $page) => $page->has('subscriptions.data', 0));
        $this->get("/admin/users/{$bill->user()->firstOrFail()->public_id}")
            ->assertInertia(fn (AssertableInertia $page) => $page->has('subscriptions', 1)->where('subscriptions.0.id', $id));
    }

    public function test_transactions_can_be_filtered(): void
    {
        $paid = $this->paid(user: ['email' => 'rina@example.com']);
        $this->travelTo('2026-03-12 18:30:00'); // 13 Maret pukul 01.30 di Jakarta
        $odd = $this->bill('pro');
        $odd->update(['problem' => PaymentProblem::Mismatch]);
        $this->admin(RoleCode::FinanceAdmin);

        $cases = [
            '' => [$odd, $paid],
            'search=rina' => [$paid],
            'search='.$odd->order_id => [$odd],
            'search=%25' => [],
            'status=paid' => [$paid],
            'plan=pro' => [$odd],
            'from=2026-03-13' => [$odd],
            'to=2026-03-12' => [$paid],
            'from=2026-03-10&to=2026-03-13' => [$odd, $paid],
            'from=salah' => [$odd, $paid],
            'review=1' => [$odd],
        ];

        foreach ($cases as $query => $expected) {
            $this->get("/admin/transactions?$query")->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('admin/transactions/index')
                ->where('transactions.data', fn ($rows) => collect($rows)->pluck('id')->all() === array_column($expected, 'public_id')));
        }
    }

    public function test_the_export_is_complete_logged_and_safe_for_spreadsheets(): void
    {
        $paid = $this->paid(user: ['name' => '=HYPERLINK("http://x")', 'email' => 'rina@example.com']);
        $this->bill('pro');
        $this->admin(RoleCode::FinanceAdmin);

        $response = $this->get('/admin/transactions/export?status=paid')->assertOk();
        $lines = array_filter(explode("\n", substr($response->streamedContent(), 3)));
        $rows = array_map(fn (string $line) => str_getcsv($line, escape: ''), array_values($lines));

        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertCount(2, $rows);
        $this->assertSame([$paid->order_id, '2026-03-10 15:00:00'], array_slice($rows[1], 0, 2));
        $this->assertSame(["'=HYPERLINK(\"http://x\")", 'rina@example.com', 'Basic', 'new', (string) $paid->amount], array_slice($rows[1], 3, 5));
        $log = AuditLog::where('action', 'transactions.exported')->sole();
        $this->assertEquals(['status' => 'paid', 'rows' => 1], $log->after);
    }

    public function test_an_admin_can_ask_midtrans_for_the_status(): void
    {
        $bill = $this->bill();
        $this->admin(RoleCode::FinanceAdmin);

        $this->post("/admin/transactions/{$bill->public_id}/check")->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::Pending, $bill->refresh()->status);

        $this->midtrans->isDown = true;
        $this->post("/admin/transactions/{$bill->public_id}/check")->assertSessionHasErrors('check');

        $this->midtrans->isDown = false;
        $this->midtrans->set($bill->order_id, 'settlement', $bill->amount);
        $this->post("/admin/transactions/{$bill->public_id}/check")->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::Paid, $bill->refresh()->status);
        $this->assertSame(1, AuditLog::where('action', 'transaction.checked')->count());
    }

    public function test_only_unfinished_notifications_of_the_bill_can_be_processed_again(): void
    {
        $bill = $this->bill();
        $other = $this->bill('pro');
        $event = fn (PaymentTransaction $row, bool $isDone) => PaymentWebhookEvent::create([
            'provider' => 'midtrans', 'event_key' => (string) Str::uuid(), 'order_id' => $row->order_id, 'event' => 'settlement',
            'status' => $isDone ? 'processed' : 'failed', 'received_at' => now(), 'processed_at' => $isDone ? now() : null, 'payload' => [],
        ]);
        [$failed, $done, $foreign] = [$event($bill, false), $event($bill, true), $event($other, false)];
        Queue::fake();
        $this->admin(RoleCode::FinanceAdmin);
        $url = "/admin/transactions/{$bill->public_id}/webhooks";

        $this->post("$url/{$done->id}")->assertNotFound();
        $this->post("$url/{$foreign->id}")->assertNotFound();
        $this->post("$url/{$failed->id}")->assertRedirect();

        Queue::assertPushed(ProcessWebhook::class, 1);
        $this->get("/admin/transactions/{$bill->public_id}")->assertInertia(fn (AssertableInertia $page) => $page->component('admin/transactions/show')->has('webhooks', 2));
    }

    public function test_a_refund_needs_a_request_and_a_decision_by_two_roles(): void
    {
        $bill = $this->paid();
        $subscription = Subscription::findOrFail($bill->subscription_id);
        $finance = $this->admin(RoleCode::FinanceAdmin);
        $url = "/admin/transactions/{$bill->public_id}";

        $this->post("$url/refunds", ['amount' => $bill->amount + 1, 'reason' => 'x'])->assertSessionHasErrors('amount');
        $this->post("$url/refunds", ['amount' => $bill->amount, 'reason' => 'Salah beli'])->assertSessionHasNoErrors();
        $refund = Refund::sole();
        $this->assertSame([RefundStatus::Requested, $finance->id], [$refund->status, $refund->requested_by]);
        $this->put("/admin/refunds/{$refund->public_id}/approve")->assertForbidden();
        $this->assertSame(PaymentStatus::Paid, $bill->refresh()->status);

        $super = $this->admin();
        $this->get('/admin/transactions')->assertInertia(fn (AssertableInertia $page) => $page->has('openRefunds', 1)->where('openRefunds.0.transaction_id', $bill->public_id));
        $this->get($url)->assertInertia(fn (AssertableInertia $page) => $page->where('transaction.refundable', 0)->where('transaction.refunds_automatically', true));
        $this->put("/admin/refunds/{$refund->public_id}/approve")->assertRedirect();

        $this->assertSame([RefundStatus::Completed, $super->id], [$refund->refresh()->status, $refund->decided_by]);
        $this->assertSame(PaymentStatus::Refunded, $bill->refresh()->status);
        $this->assertSame(SubscriptionStatus::Refunded, $subscription->refresh()->status);
        Http::assertSentCount(3); // checkout, status, refund
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/refund') && $request['amount'] === $bill->amount);
        $this->assertSame(['refund.requested', 'refund.approved'], AuditLog::where('action', 'like', 'refund.%')->orderBy('id')->pluck('action')->all());

        // Keputusan kedua tidak mengirim uang lagi.
        $this->put("/admin/refunds/{$refund->public_id}/approve")->assertRedirect();
        Http::assertSentCount(3);
    }

    public function test_deciding_a_refund_asks_for_the_password(): void
    {
        $bill = $this->paid();
        $this->admin();
        $this->post("/admin/transactions/{$bill->public_id}/refunds", ['amount' => 1000, 'reason' => 'x']);
        $refund = Refund::sole();
        $this->withSession(['auth.password_confirmed_at' => 0]);

        foreach (['approve', 'complete', 'reject'] as $decision) {
            $this->put("/admin/refunds/{$refund->public_id}/$decision")->assertRedirect('/user/confirm-password');
        }

        $this->assertSame(RefundStatus::Requested, $refund->refresh()->status);
    }

    public function test_a_refused_refund_can_be_rejected_and_requested_again(): void
    {
        $bill = $this->paid();
        $this->admin();
        $this->post("/admin/transactions/{$bill->public_id}/refunds", ['amount' => $bill->amount, 'reason' => 'x']);
        $refund = Refund::sole();
        $this->midtrans->refundAnswer = ['status_code' => '418', 'status_message' => 'Saldo tidak cukup'];

        $this->put("/admin/refunds/{$refund->public_id}/approve")->assertRedirect();
        $this->assertSame([RefundStatus::Failed, PaymentStatus::Paid], [$refund->refresh()->status, $bill->refresh()->status]);
        $this->get("/admin/transactions/{$bill->public_id}")->assertInertia(fn (AssertableInertia $page) => $page->where('refunds.0.error', fn ($error) => str_contains((string) $error, 'Saldo tidak cukup')));

        $this->put("/admin/refunds/{$refund->public_id}/reject")->assertRedirect();
        $this->assertSame([RefundStatus::Rejected, $bill->amount], [$refund->refresh()->status, $bill->refresh()->refundable()]);
    }

    public function test_virtual_account_refunds_are_sent_by_hand(): void
    {
        $bill = $this->paid(method: 'bank_transfer');
        $this->admin();
        $this->post("/admin/transactions/{$bill->public_id}/refunds", ['amount' => 10000, 'reason' => 'x']);
        $refund = Refund::sole();

        $this->get("/admin/transactions/{$bill->public_id}")->assertInertia(fn (AssertableInertia $page) => $page->where('transaction.refunds_automatically', false));
        $this->put("/admin/refunds/{$refund->public_id}/approve")->assertRedirect();
        $this->assertSame(RefundStatus::Requested, $refund->refresh()->status);

        $this->put("/admin/refunds/{$refund->public_id}/complete")->assertRedirect();
        $this->assertSame([RefundStatus::Completed, true], [$refund->refresh()->status, $refund->is_manual]);
        $this->assertSame([PaymentStatus::PartiallyRefunded, 10000], [$bill->refresh()->status, $bill->refunded_amount]);
        $this->assertSame(SubscriptionStatus::Active, Subscription::findOrFail($bill->subscription_id)->status);
        Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/refund'));
    }

    public function test_the_overview_shows_money_only_to_those_who_may_see_it(): void
    {
        $bill = $this->paid();
        $this->bill()->update(['status' => PaymentStatus::Expired]);
        $this->bill();
        $this->travel(5)->minutes();
        $this->admin(RoleCode::ContentAdmin);
        $this->get('/admin')->assertInertia(fn (AssertableInertia $page) => $page->where('subscribers', null)->where('payments', null));
        $this->admin(RoleCode::SupportAdmin);
        $this->get('/admin')->assertInertia(fn (AssertableInertia $page) => $page->where('subscribers', 1)->where('payments', null));
        $this->admin(RoleCode::FinanceAdmin);
        $this->get('/admin')->assertInertia(fn (AssertableInertia $page) => $page->component('admin/overview')
            ->where('payments.revenue', $bill->amount)->where('payments.success_rate', 50)->where('payments.needs_review', 0)->has('payments.recent', 3));
    }
}
