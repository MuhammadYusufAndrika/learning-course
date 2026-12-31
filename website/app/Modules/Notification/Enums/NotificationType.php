<?php

namespace App\Modules\Notification\Enums;

enum NotificationType: string
{
    case PaymentSucceeded = 'payment_succeeded';
    case PaymentFailed = 'payment_failed';
    case PaymentExpired = 'payment_expired';
    case PaymentRefunded = 'payment_refunded';
    case SubscriptionEnding = 'subscription_ending';
    case SubscriptionEnded = 'subscription_ended';
    case SubscriptionCanceled = 'subscription_canceled';
    case QuotaLow = 'quota_low';
    /** Periode dari store dimulai. Kuitansinya dikirim oleh store. */
    case PlanActive = 'plan_active';
    case PlanPastDue = 'plan_past_due';
    case StudyReminder = 'study_reminder';
    case Welcome = 'welcome';
    case AssessmentResult = 'assessment_result';
    case NewContent = 'new_content';
    case AchievementEarned = 'achievement_earned';
    case PaymentReview = 'payment_review';

    /** Email dan push yang boleh dimatikan pengguna. Sisanya menyangkut uang, atau hanya tampil di aplikasi. */
    public function isOptional(): bool
    {
        return in_array($this, [self::SubscriptionEnding, self::SubscriptionEnded, self::QuotaLow, self::StudyReminder, self::AssessmentResult, self::NewContent], true);
    }

    public function sendsEmail(): bool
    {
        // Email hanya untuk urusan paket dan pembayaran yang tidak boleh terlewat.
        return in_array($this, [
            self::PaymentSucceeded, self::PaymentFailed, self::PaymentRefunded, self::PaymentReview,
            self::SubscriptionEnding, self::SubscriptionEnded, self::PlanPastDue, self::QuotaLow,
        ], true);
    }

    /** Pengingat harian hanya berguna saat itu juga, jadi tidak menumpuk di daftar pemberitahuan. */
    public function showsInApp(): bool
    {
        return $this !== self::StudyReminder;
    }

    /** Pekerjaan admin dilakukan di web, dan ucapan selamat cukup terlihat saat siswa sedang di aplikasi. */
    public function sendsPush(): bool
    {
        return ! in_array($this, [self::PaymentReview, self::Welcome, self::AchievementEarned], true);
    }

    /** Channel notifikasi Android. Namanya sama dengan yang didaftarkan aplikasi. */
    public function channel(): string
    {
        return in_array($this, [self::StudyReminder, self::AssessmentResult, self::NewContent], true) ? 'study' : 'account';
    }

    public function label(): string
    {
        return match ($this) {
            self::PaymentSucceeded => 'Payment received',
            self::PaymentFailed => 'Payment not accepted',
            self::PaymentExpired => 'Bill expired',
            self::PaymentRefunded => 'Money sent back',
            self::SubscriptionEnding => 'Plan ends soon',
            self::SubscriptionEnded => 'Plan has ended',
            self::SubscriptionCanceled => 'Renewal stopped',
            self::QuotaLow => 'AI minutes running low',
            self::PlanActive => 'Plan is active',
            self::PlanPastDue => 'Renewal could not be charged',
            self::StudyReminder => 'Daily study reminder',
            self::Welcome => 'Welcome',
            self::AssessmentResult => 'Test result',
            self::NewContent => 'New course at your level',
            self::AchievementEarned => 'Achievement earned',
            self::PaymentReview => 'Payment needs a check',
        };
    }

    /** @return list<self> */
    public static function optional(): array
    {
        return array_values(array_filter(self::cases(), fn (self $type) => $type->isOptional()));
    }
}
