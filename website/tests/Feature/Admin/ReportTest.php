<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Administration\Models\AuditLog;
use App\Modules\Administration\Services\BusinessReport;
use App\Modules\Ai\Enums\AiPurpose;
use App\Modules\Ai\Models\AiProvider;
use App\Modules\Ai\Models\AiUsageRecord;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Learning\Models\LearningActivity;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Payment\Models\StoreProduct;
use App\Modules\Payment\Models\StoreTransaction;
use App\Modules\Subscription\Enums\SubscriptionStatus;
use App\Modules\Subscription\Models\Subscription;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\BuildsCourses;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use BuildsCourses, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Pukul 01.30 tanggal 10 di Jakarta, sementara di UTC masih tanggal 9.
        $this->travelTo('2026-03-09 18:30:00');
        config(['ai.report_timezone' => 'Asia/Jakarta']);
    }

    private function signIn(RoleCode $role = RoleCode::FinanceAdmin): User
    {
        $user = User::factory()->withTwoFactor()->withRole($role)->create(['created_at' => '2025-01-01']);
        $this->actingAs($user);

        return $user;
    }

    private function learner(string $since = '2025-01-01'): User
    {
        return User::factory()->withRole(RoleCode::Student)->create(['created_at' => $since]);
    }

    private function plan(string $code): SubscriptionPlan
    {
        return SubscriptionPlan::where('code', $code)->orderByDesc('version')->firstOrFail();
    }

    /** @param array<string, mixed> $extra */
    private function subscribe(User $user, string $from, string $to, string $plan = 'basic', array $extra = []): Subscription
    {
        $status = $to > now()->toDateTimeString() ? SubscriptionStatus::Active : SubscriptionStatus::Expired;

        return Subscription::create(['user_id' => $user->id, 'subscription_plan_id' => $this->plan($plan)->id, 'status' => $status, 'starts_at' => $from, 'ends_at' => $to, ...$extra]);
    }

    private function bill(User $user, int $amount, ?string $paidAt, PaymentStatus $status = PaymentStatus::Paid, int $refunded = 0): void
    {
        PaymentTransaction::create([
            'user_id' => $user->id, 'subscription_plan_id' => $this->plan('basic')->id, 'kind' => 'new', 'plan_code' => 'basic', 'plan_name' => 'Basic',
            'provider' => 'midtrans', 'order_id' => Str::random(20), 'amount' => $amount, 'refunded_amount' => $refunded, 'status' => $status,
            'expires_at' => now(), 'paid_at' => $paidAt, 'created_at' => $paidAt ?? now(),
        ]);
    }

    private function talk(User $user, int $seconds, int $micros, string $at, AiPurpose $purpose = AiPurpose::Voice): void
    {
        AiUsageRecord::create([
            'user_id' => $user->id, 'ai_provider_id' => AiProvider::firstOrFail()->id, 'purpose' => $purpose, 'model' => 'm',
            'seconds' => $seconds, 'estimated_cost_micros' => $micros, 'currency' => 'USD', 'occurred_at' => $at,
        ]);
    }

    private function study(User $user, string $type, string $at, int $seconds = 0): void
    {
        LearningActivity::create(['user_id' => $user->id, 'type' => $type, 'seconds' => $seconds, 'occurred_at' => $at, 'local_date' => substr($at, 0, 10)]);
    }

    /** @return array{0: mixed, 1: mixed} nilai sekarang dan periode sebelumnya */
    private function metric(string $name, int $range = 7): array
    {
        $row = app(BusinessReport::class)->build($range)['metrics'][$name];

        return [$row['value'], $row['previous']];
    }

    public function test_only_roles_with_the_permission_see_reports(): void
    {
        foreach ([RoleCode::ContentAdmin, RoleCode::SupportAdmin, RoleCode::Student] as $role) {
            $this->signIn($role);
            $this->get('/admin/reports')->assertForbidden();
            $this->get('/admin/reports/export')->assertForbidden();
        }

        $this->signIn();
        $this->get('/admin/reports?days=5')->assertInertia(fn (AssertableInertia $page) => $page->component('admin/reports')
            ->where('range', 30)->has('days', 30)->where('metrics.margin.value', null)->where('metrics.churn_rate.value', null)->where('today.plans.0.name', 'Free'));
        $this->put('/admin/reports/rate', ['usd_rate' => 16000])->assertForbidden();
    }

    public function test_days_follow_the_report_time_zone(): void
    {
        $user = $this->learner('2026-03-09 16:59:59');
        $this->learner('2026-03-09 17:00:00');
        $this->study($user, 'lesson_completed', '2026-03-09 16:59:59');
        $this->study($user, 'conversation_completed', '2026-03-09 17:00:00');
        $this->study($user, 'study_time', '2026-03-09 18:00:00', 60);
        $this->bill($user, 59000, '2026-03-03 16:59:59');
        $this->bill($user, 59000, '2026-03-03 17:00:00', refunded: 9000);
        $this->talk($user, 90, 250000, '2026-03-09 17:30:00');

        $days = app(BusinessReport::class)->days(7);
        $this->assertSame(['2026-03-04', '2026-03-10'], [$days[0]['date'], $days[6]['date']]);
        $this->assertSame([50000, 9000], [$days[0]['revenue'], $days[0]['refunds']]);
        $this->assertSame([1, 1, 1, 0], [$days[5]['new_users'], $days[5]['active_learners'], $days[5]['lessons'], $days[5]['conversations']]);
        $this->assertSame([1, 1, 0, 1, 90, 0.25], [$days[6]['new_users'], $days[6]['active_learners'], $days[6]['lessons'], $days[6]['conversations'], $days[6]['ai_seconds'], $days[6]['ai_cost']]);
    }

    public function test_the_previous_period_ends_at_the_same_hour(): void
    {
        $this->learner('2026-03-02 18:29:00');
        $this->learner('2026-03-02 18:31:00');
        $this->learner('2026-03-04 00:00:00');
        $this->assertSame([1, 1], $this->metric('new_users'));
    }

    public function test_churn_and_conversion_count_people_not_periods(): void
    {
        [$stays, $leaves, $new] = [$this->learner(), $this->learner(), $this->learner()];
        $this->learner();
        $this->subscribe($stays, '2026-02-05', '2026-03-05');
        $this->subscribe($stays, '2026-03-05', '2026-04-05');
        $this->subscribe($leaves, '2026-02-06', '2026-03-06');
        $this->subscribe($new, '2026-03-08', '2026-04-08');
        // Perpanjangan yang dibatalkan sebelum dimulai tidak pernah berjalan.
        $this->subscribe($leaves, '2026-03-06', '2026-04-06', extra: ['status' => SubscriptionStatus::Refunded]);

        $this->assertSame([50.0, 0.0], $this->metric('churn_rate'));
        $this->assertSame([75.0, 50.0], $this->metric('conversion_rate'));
        $this->assertSame(2, app(BusinessReport::class)->build(7)['today']['paying']);
    }

    public function test_google_income_is_estimated_without_test_purchases(): void
    {
        [$buyer, $tester, $refunded] = [$this->learner(), $this->learner(), $this->learner()];
        $price = $this->plan('basic')->price;
        $this->subscribe($buyer, '2026-03-08', '2026-04-08', extra: ['source' => 'google']);
        $this->subscribe($tester, '2026-03-08', '2026-04-08', 'pro', ['source' => 'google']);
        $this->subscribe($refunded, '2026-03-07', '2026-03-08', extra: ['source' => 'google', 'status' => SubscriptionStatus::Refunded]);
        StoreProduct::sell('pro', 'google', 'plan_pro', 'monthly');
        StoreTransaction::create([
            'user_id' => $tester->id, 'store_product_id' => StoreProduct::firstOrFail()->id, 'store' => 'google', 'purchase_token_hash' => StoreTransaction::hash('T'),
            'purchase_token' => 'T', 'state' => 'active', 'is_test' => true, 'checked_at' => now(), 'raw' => [],
        ]);
        $this->bill($buyer, 40000, '2026-03-08 08:00:00');

        $this->assertSame([$price, 0], $this->metric('google_revenue'));
        $this->assertSame([$price + 40000, 0], $this->metric('income'));
        $today = app(BusinessReport::class)->build(7)['today'];
        $this->assertSame([1, $price, $price], [$today['paying'], $today['mrr'], $today['mrr_renewing']]);
        $this->assertSame([['name' => 'Free', 'users' => 2], ['name' => 'Basic', 'users' => 1]], $today['plans']);
    }

    public function test_the_margin_needs_an_exchange_rate(): void
    {
        [$first, $second] = [$this->learner(), $this->learner()];
        $this->bill($first, 100000, '2026-03-08 08:00:00');
        $this->bill($first, 59000, null, PaymentStatus::Expired);
        $this->talk($first, 600, 900000, '2026-03-08 08:00:00');
        $this->talk($second, 0, 100000, '2026-03-08 08:00:00', AiPurpose::Evaluation);
        $this->talk($second, 0, 1000000, '2026-03-08 08:00:00', AiPurpose::Grading);

        $this->assertSame([null, null], $this->metric('margin'));
        $this->assertSame([2, 0], $this->metric('ai_cost'));
        $this->assertSame([1, null], $this->metric('ai_cost_per_user'));
        $this->assertSame([0.1, null], $this->metric('ai_cost_per_minute'));
        $this->assertSame([50, null], $this->metric('payment_success_rate'));

        $this->signIn(RoleCode::SuperAdmin);
        $this->put('/admin/reports/rate', ['usd_rate' => 12])->assertSessionHasErrors('usd_rate');
        $this->put('/admin/reports/rate', ['usd_rate' => 16000])->assertSessionHasNoErrors();
        $this->assertSame([68000, 0], $this->metric('margin'));
        $this->assertSame([68, null], $this->metric('margin_rate'));
        $this->assertSame(['usd_rate' => 16000], AuditLog::where('action', 'reports.rate_updated')->sole()->after);
        $this->put('/admin/reports/rate', ['usd_rate' => null])->assertSessionHasNoErrors();
        $this->assertNull(app(BusinessReport::class)->usdRate());
    }

    public function test_the_export_has_a_line_for_every_day(): void
    {
        $this->bill($this->learner(), 59000, '2026-03-09 18:00:00');
        $this->signIn();
        $response = $this->get('/admin/reports/export?days=7')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $lines = explode("\n", trim($response->streamedContent()));
        $this->assertCount(8, $lines);
        $this->assertStringStartsWith("\xEF\xBB\xBFDate,", $lines[0]);
        $this->assertSame('2026-03-10,0,0,0,0,59000,0,0,0,0', $lines[7]);
        $this->assertSame(['days' => 7], AuditLog::where('action', 'reports.exported')->sole()->after);
    }

    public function test_course_completion_and_ai_cost_are_on_the_overview(): void
    {
        $course = $this->course();

        foreach ([now(), null, null] as $completedAt) {
            CourseEnrollment::create(['user_id' => $this->learner()->id, 'course_id' => $course->id, 'enrolled_at' => now(), 'completed_at' => $completedAt]);
        }

        $this->talk($this->learner(), 120, 500000, '2026-03-08 08:00:00');
        $this->assertSame([['title' => 'Kursus', 'started' => 3, 'completed' => 1, 'percent' => 33]], app(BusinessReport::class)->build(7)['courses']);
        $this->signIn();
        $this->get('/admin')->assertInertia(fn (AssertableInertia $page) => $page->where('courseCompletion', 33)->where('ai', ['cost' => 0.5, 'seconds' => 120]));
        $this->signIn(RoleCode::ContentAdmin);
        $this->get('/admin')->assertInertia(fn (AssertableInertia $page) => $page->where('ai', null));
    }

    public function test_the_user_page_shows_progress_and_ai_use(): void
    {
        $user = $this->learner();
        $lesson = $this->lesson($this->course());
        $this->actingAs($user)->post("/learn/lessons/{$lesson->public_id}/complete");
        $this->talk($user, 120, 500000, '2026-03-08 08:00:00');
        $url = "/admin/users/{$user->public_id}";

        $this->signIn(RoleCode::SuperAdmin);
        $this->get($url)->assertInertia(fn (AssertableInertia $page) => $page->where('progress.lessons_completed', 1)->where('progress.xp', 240)
            ->where('progress.courses.0', ['title' => 'Kursus', 'completed' => 1, 'total' => 1, 'percent' => 100])->where('usage.seconds', 120)->where('usage.cost', 0.5));
        $this->signIn(RoleCode::SupportAdmin);
        $this->get($url)->assertInertia(fn (AssertableInertia $page) => $page->where('progress.lessons_completed', 1)->where('usage', null));
    }

    public function test_the_rate_is_kept_as_a_whole_number(): void
    {
        app(Settings::class)->put(BusinessReport::USD_RATE, 'x');
        $this->assertNull(app(BusinessReport::class)->usdRate());
        $this->assertSame(CarbonImmutable::parse('2026-03-10')->toDateString(), app(BusinessReport::class)->days(1)[0]['date']);
    }
}
