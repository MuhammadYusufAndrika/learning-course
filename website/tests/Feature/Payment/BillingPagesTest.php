<?php

namespace Tests\Feature\Payment;

use App\Models\User;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Support\Api\ApiException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Support\FakeMidtrans;
use Tests\TestCase;

class BillingPagesTest extends TestCase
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
    }

    private function buy(string $plan, string $status = 'settlement'): PaymentTransaction
    {
        $this->actingAs($this->user)->post("/billing/checkout/$plan", ['request_id' => (string) Str::uuid()])->assertRedirect();
        $bill = PaymentTransaction::latest('id')->firstOrFail();
        $this->midtrans->set($bill->order_id, $status, $bill->amount);
        $this->from("/billing/payments/{$bill->public_id}")->post("/billing/payments/{$bill->public_id}/verify")->assertRedirect("/billing/payments/{$bill->public_id}");

        return $bill->refresh();
    }

    private function nextSteps(TestResponse $response): array
    {
        return $response->assertOk()->inertiaProps('options');
    }

    public function test_guests_see_the_plans_and_must_sign_in_to_buy(): void
    {
        $this->get('/pricing')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('pricing')
            ->has('plans', 4)->where('plans.0.code', 'free')->where('plans.0.price', 0)->where('options', null)->where('subscription', null));
        $this->get('/billing/checkout/basic')->assertRedirect('/login');
        $this->get('/billing')->assertRedirect('/login');
    }

    public function test_plans_offer_the_right_next_step(): void
    {
        $this->assertSame(['basic' => 'new', 'pro' => 'new', 'premium' => 'new'], array_filter($this->nextSteps($this->actingAs($this->user)->get('/pricing'))));

        $this->buy('pro');
        $this->assertSame(['basic' => 'downgrade', 'pro' => 'renewal', 'premium' => 'upgrade'], array_filter($this->nextSteps($this->get('/pricing'))));
    }

    public function test_checkout_shows_what_is_paid_and_lost(): void
    {
        $basic = $this->buy('basic');
        $this->travel(10)->days();

        $this->get('/billing/checkout/pro')->assertInertia(fn (AssertableInertia $page) => $page->component('billing/checkout')
            ->where('isAvailable', true)->where('quote.kind', 'upgrade')->where('quote.current_plan', $basic->plan_name)
            ->where('quote.price', SubscriptionPlan::where('code', 'pro')->firstOrFail()->price)
            ->where('quote.forfeited_seconds', SubscriptionPlan::where('code', 'basic')->firstOrFail()->ai_quota_seconds)
            ->whereNot('quote.forfeited_until', null));
        $this->get('/billing/checkout/unknown')->assertRedirect('/pricing');
        $this->get('/billing/checkout/free')->assertRedirect();
    }

    public function test_paying_leads_to_midtrans_and_back_to_the_real_status(): void
    {
        $key = (string) Str::uuid();
        $url = $this->actingAs($this->user)->post('/billing/checkout/basic', ['request_id' => $key, 'amount' => 1])->headers->get('Location');
        $bill = PaymentTransaction::sole();
        $this->assertStringContainsString($bill->order_id, (string) $url);
        $this->assertStringStartsWith('https://app.sandbox.midtrans.com/', (string) $url);

        // Klik kedua memakai tagihan yang sama.
        $this->post('/billing/checkout/basic', ['request_id' => $key])->assertRedirect($url);
        $this->assertSame(1, PaymentTransaction::count());
        Http::assertSentCount(1);

        // Parameter di alamat kembali tidak mengubah apa pun.
        $page = "/billing/payments/{$bill->public_id}";
        $this->get("$page?order_id={$bill->order_id}&transaction_status=settlement&status_code=200")
            ->assertInertia(fn (AssertableInertia $page) => $page->component('billing/payment')->where('payment.status', 'pending')->where('payment.checkout_url', $url));

        $this->midtrans->set($bill->order_id, 'settlement', $bill->amount);
        $this->from($page)->post("$page/verify")->assertRedirect($page);
        $this->get($page)->assertInertia(fn (AssertableInertia $page) => $page->where('payment.status', 'paid')->where('payment.checkout_url', null));
        $this->get('/billing')->assertInertia(fn (AssertableInertia $page) => $page->component('billing/index')
            ->where('subscription.plan.code', 'basic')->where('subscription.is_paid', true)->has('payments.data', 1));
        $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->where('subscription.plan.code', 'basic')->has('ai_quota.available_seconds'));
    }

    public function test_a_payment_page_survives_an_unreachable_gateway(): void
    {
        $this->actingAs($this->user)->post('/billing/checkout/basic', ['request_id' => (string) Str::uuid()]);
        $bill = PaymentTransaction::sole();
        $this->midtrans->isDown = true;
        $page = "/billing/payments/{$bill->public_id}";

        $this->from($page)->post("$page/verify")->assertRedirect($page);
        $this->assertSame(PaymentStatus::Pending, $bill->refresh()->status);
    }

    public function test_payments_of_others_are_hidden(): void
    {
        $bill = $this->buy('basic');
        $this->actingAs(User::factory()->withRole(RoleCode::Student)->create());

        $this->get("/billing/payments/{$bill->public_id}")->assertNotFound();
        $this->post("/billing/payments/{$bill->public_id}/verify")->assertNotFound();
        $this->get('/billing')->assertInertia(fn (AssertableInertia $page) => $page->has('payments.data', 0));
    }

    public function test_reminders_can_be_stopped_and_resumed(): void
    {
        $this->buy('basic');

        $this->put('/billing/cancel', ['canceled' => true])->assertRedirect();
        $this->get('/billing')->assertInertia(fn (AssertableInertia $page) => $page->where('subscription.is_canceled', true)->where('subscription.plan.code', 'basic'));
        $this->put('/billing/cancel', ['canceled' => false])->assertRedirect();
        $this->get('/billing')->assertInertia(fn (AssertableInertia $page) => $page->where('subscription.is_canceled', false));
    }

    public function test_without_a_key_nothing_can_be_bought(): void
    {
        config(['payment.midtrans.server_key' => null]);
        $this->actingAs($this->user);

        $this->get('/billing/checkout/basic')->assertInertia(fn (AssertableInertia $page) => $page->where('isAvailable', false));
        $this->from('/billing/checkout/basic')->post('/billing/checkout/basic', ['request_id' => (string) Str::uuid()])->assertRedirect('/billing/checkout/basic');
        $this->assertSame(0, PaymentTransaction::count());
        Http::assertNothingSent();
    }

    public function test_locked_material_leads_to_the_plans(): void
    {
        $this->actingAs($this->user);
        $this->app['router']->middleware('web')->get('/locked-example', fn () => throw new ApiException('entitlement_required', 403, 'Terkunci'));

        $this->get('/locked-example')->assertRedirect('/pricing');
        $this->getJson('/locked-example')->assertForbidden()->assertJsonPath('error.code', 'entitlement_required');
        Http::assertNotSent(fn (Request $request) => true);
    }
}
