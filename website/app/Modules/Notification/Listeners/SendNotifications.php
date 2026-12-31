<?php

namespace App\Modules\Notification\Listeners;

use App\Models\User;
use App\Modules\Analytics\Events\AchievementEarned;
use App\Modules\Assessment\Events\AssessmentFinished;
use App\Modules\Identity\Enums\PermissionCode;
use App\Modules\Learning\Events\NewCourseAvailable;
use App\Modules\Learning\Events\StudyReminderDue;
use App\Modules\Notification\Enums\NotificationType;
use App\Modules\Notification\Services\Notifier;
use App\Modules\Payment\Enums\PaymentProblem;
use App\Modules\Payment\Events\PaymentFailed;
use App\Modules\Payment\Events\PaymentNeedsReview;
use App\Modules\Payment\Events\PaymentRefunded;
use App\Modules\Payment\Events\PaymentSucceeded;
use App\Modules\Subscription\Enums\PurchaseKind;
use App\Modules\Subscription\Events\QuotaRanLow;
use App\Modules\Subscription\Events\StorePeriodStarted;
use App\Modules\Subscription\Events\SubscriptionCanceled;
use App\Modules\Subscription\Events\SubscriptionEnded;
use App\Modules\Subscription\Events\SubscriptionEnding;
use App\Modules\Subscription\Events\SubscriptionPastDue;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Diproses di queue, supaya kegagalan di sini tidak mengganggu pembayaran atau percakapan. */
class SendNotifications implements ShouldQueue
{
    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(private readonly Notifier $notifier) {}

    /** @return array<class-string, string> */
    public function subscribe(): array
    {
        return [
            PaymentSucceeded::class => 'paid',
            PaymentFailed::class => 'paymentFailed',
            PaymentRefunded::class => 'refunded',
            PaymentNeedsReview::class => 'needsReview',
            SubscriptionEnding::class => 'ending',
            SubscriptionEnded::class => 'ended',
            SubscriptionCanceled::class => 'canceled',
            QuotaRanLow::class => 'quotaLow',
            StorePeriodStarted::class => 'storePeriod',
            SubscriptionPastDue::class => 'pastDue',
            StudyReminderDue::class => 'study',
            Registered::class => 'welcome',
            AssessmentFinished::class => 'assessment',
            NewCourseAvailable::class => 'newCourse',
            AchievementEarned::class => 'achievement',
        ];
    }

    public function paid(PaymentSucceeded $event): void
    {
        $startsNow = in_array($event->kind, [PurchaseKind::New, PurchaseKind::Upgrade], true);
        $this->send($event->userId, NotificationType::PaymentSucceeded, fn (User $user) => [
            'title' => $startsNow
                ? __('Your :plan plan is active', ['plan' => $event->planName])
                : __('Payment for your :plan plan received', ['plan' => $event->planName]),
            'body' => __($startsNow
                ? 'We received :amount. Your plan is active until :end.'
                : 'We received :amount. The paid period runs from :start to :end.', [
                    'amount' => Money::format($event->amount, $event->currency),
                    'start' => self::date($event->startsAt, $user),
                    'end' => self::date($event->endsAt, $user),
                ]),
        ], self::payment($event->paymentId));
    }

    public function paymentFailed(PaymentFailed $event): void
    {
        $this->send($event->userId, $event->isExpired ? NotificationType::PaymentExpired : NotificationType::PaymentFailed, fn () => $event->isExpired ? [
            'title' => __('Your bill has expired'),
            'body' => __('The bill for the :plan plan was not paid in time. Nothing has changed, and you can make a new one.', ['plan' => $event->planName]),
        ] : [
            'title' => __('Your payment was not accepted'),
            'body' => __('The payment for the :plan plan failed, so the plan was not activated. You can try again or use another payment method.', ['plan' => $event->planName]),
        ], self::payment($event->paymentId));
    }

    public function refunded(PaymentRefunded $event): void
    {
        $this->send($event->userId, NotificationType::PaymentRefunded, fn () => [
            'title' => __('We sent money back to you'),
            'body' => __($event->isFull
                ? ':amount for the :plan plan has been refunded, and the plan has ended.'
                : ':amount for the :plan plan has been refunded. Your plan does not change.', [
                    'amount' => Money::format($event->amount, $event->currency), 'plan' => $event->planName,
                ]),
        ], self::payment($event->paymentId));
    }

    public function needsReview(PaymentNeedsReview $event): void
    {
        $problem = match ($event->problem) {
            PaymentProblem::Challenge => 'Midtrans is holding a card payment. Accept or deny it in the Midtrans dashboard.',
            PaymentProblem::Mismatch => 'The amount at Midtrans does not match the bill. The plan was not activated.',
            PaymentProblem::Chargeback => 'The bank has taken the money back. Decide whether the plan should be suspended.',
            PaymentProblem::GatewayError => 'The payment page could not be created.',
        };

        User::whereRelation('roles.permissions', 'code', PermissionCode::TransactionsView->value)
            ->eachById(fn (User $user) => $this->send($user->id, NotificationType::PaymentReview, fn () => [
                'title' => __('Check payment :order', ['order' => $event->orderId]),
                'body' => __($problem),
            ], route('admin.transactions.show', $event->paymentId, false)));
    }

    public function ending(SubscriptionEnding $event): void
    {
        $this->send($event->userId, NotificationType::SubscriptionEnding, fn (User $user) => [
            'title' => __('Your :plan plan ends soon', ['plan' => $event->planName]),
            'body' => __('It ends on :date and is not renewed automatically. Pay for the next month to keep your access.', ['date' => self::date($event->endsAt, $user)]),
        ], self::billing());
    }

    public function ended(SubscriptionEnded $event): void
    {
        $this->send($event->userId, NotificationType::SubscriptionEnded, fn () => [
            'title' => __('Your :plan plan has ended', ['plan' => $event->planName]),
            'body' => __('You are on the Free plan now. Your progress and conversations are kept.'),
        ], self::billing());
    }

    public function canceled(SubscriptionCanceled $event): void
    {
        $this->send($event->userId, NotificationType::SubscriptionCanceled, fn (User $user) => [
            'title' => __('Your :plan plan will not be renewed', ['plan' => $event->planName]),
            'body' => __('You can use it until :date.', ['date' => self::date($event->endsAt, $user)]),
        ], self::billing());
    }

    public function quotaLow(QuotaRanLow $event): void
    {
        $this->send($event->userId, NotificationType::QuotaLow, fn () => $event->isEmpty ? [
            'title' => __('Your AI minutes are used up'),
            'body' => __('Choose a plan to keep talking with the AI tutor. Your lessons stay open.'),
        ] : [
            'title' => __('Your AI minutes are running low'),
            'body' => __('You have about :count minutes left.', ['count' => max(1, intdiv($event->secondsLeft, 60))]),
        ], self::billing());
    }

    public function storePeriod(StorePeriodStarted $event): void
    {
        $this->send($event->userId, NotificationType::PlanActive, fn (User $user) => [
            'title' => __($event->kind === PurchaseKind::Renewal ? 'Your :plan plan has been renewed' : 'Your :plan plan is active', ['plan' => $event->planName]),
            'body' => __($event->isRenewing
                ? 'It runs until :date and is then renewed automatically by Google Play.'
                : 'You can use it until :date.', ['date' => self::date($event->endsAt, $user)]),
        ], self::billing());
    }

    public function pastDue(SubscriptionPastDue $event): void
    {
        $this->send($event->userId, NotificationType::PlanPastDue, fn (User $user) => [
            'title' => __('Your :plan plan could not be renewed', ['plan' => $event->planName]),
            'body' => __('Google Play could not charge you. Update your payment method in Google Play before :date to keep your access.', ['date' => self::date($event->endsAt, $user)]),
        ], self::billing());
    }

    public function study(StudyReminderDue $event): void
    {
        $this->send($event->userId, NotificationType::StudyReminder, fn () => $event->streakDays > 1 ? [
            'title' => __('Keep your :count-day streak', ['count' => $event->streakDays]),
            'body' => __('One lesson or exercise today is enough.'),
        ] : [
            'title' => __('Time for a little German?'),
            'body' => __('You have not studied today yet. One lesson or exercise is enough.'),
        ], route('dashboard', absolute: false));
    }

    public function welcome(Registered $event): void
    {
        $this->send((int) $event->user->getAuthIdentifier(), NotificationType::Welcome, fn () => [
            'title' => __('Welcome to :app', ['app' => config('app.name')]),
            'body' => __('Take the Placement Test to find your level, or start right away with the first course.'),
        ], route('learn.assessments.index', absolute: false));
    }

    public function assessment(AssessmentFinished $event): void
    {
        $values = ['title' => $event->title, 'percent' => $event->percent, 'level' => $event->recommendedLevel];

        $this->send($event->userId, NotificationType::AssessmentResult, fn () => [
            'title' => __($event->isPassed === true ? 'You passed: :title' : 'Your result for :title', $values),
            'body' => __(match (true) {
                $event->recommendedLevel !== null => 'We suggest that you start at level :level. Your score is :percent%.',
                $event->isPassed === true => 'Your score is :percent%. Well done!',
                default => 'Your score is :percent%. Look at the answers and try again when you are ready.',
            }, $values),
        ], route('learn.assessment-attempts.show', $event->attemptId, false), ! $event->isLate);
    }

    public function newCourse(NewCourseAvailable $event): void
    {
        $this->send($event->userId, NotificationType::NewContent, fn () => [
            'title' => __('New course: :title', ['title' => $event->title]),
            'body' => __('There is a new course at level :level.', ['level' => $event->level]),
        ], route('learn.course', $event->courseId, false));
    }

    public function achievement(AchievementEarned $event): void
    {
        $this->send($event->userId, NotificationType::AchievementEarned, fn () => [
            'title' => __('New achievement: :name', ['name' => $event->name]),
            'body' => $event->xp > 0
                ? __(':description You earned :count extra XP.', ['description' => $event->description, 'count' => $event->xp])
                : $event->description,
        ], route('learn.progress', absolute: false));
    }

    /** @param callable(User): array{title: string, body: string} $text */
    private function send(int $userId, NotificationType $type, callable $text, string $path, bool $isSeen = false): void
    {
        $user = User::find($userId);

        if ($user !== null) {
            $this->notifier->send($user, $type, fn () => $text($user), $path, $isSeen);
        }
    }

    private static function date(CarbonImmutable $date, User $user): string
    {
        return $date->setTimezone($user->timezone)->settings(['locale' => $user->preferredLocale()])->isoFormat('D MMMM YYYY');
    }

    private static function payment(string $id): string
    {
        return route('billing.payments.show', $id, false);
    }

    private static function billing(): string
    {
        return route('billing.index', absolute: false);
    }
}
