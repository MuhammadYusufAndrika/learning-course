<?php

namespace App\Modules\Learning\Actions;

use App\Models\User;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Learning\Events\StudyReminderDue;
use App\Modules\Learning\Models\LearningActivity;
use App\Modules\Learning\Services\ProgressReader;
use Carbon\CarbonImmutable;

/** Dijalankan tiap jam. Tiap siswa diingatkan paling banyak sekali sehari, pada malam hari menurut zona waktunya. */
class RemindLearners
{
    private const int HOUR = 19;

    /** Yang sudah lama berhenti tidak diganggu. */
    private const int ACTIVE_DAYS = 14;

    public function __construct(private readonly ProgressReader $progress) {}

    public function handle(): void
    {
        $zones = User::query()->distinct()->pluck('timezone')
            ->filter(fn (string $zone) => CarbonImmutable::now($zone)->hour === self::HOUR);

        foreach ($zones as $zone) {
            $today = CarbonImmutable::now($zone);
            $studied = fn (string $since) => LearningActivity::query()->select('user_id')
                ->whereIn('type', ActivityType::qualifying())->where('local_date', '>=', $since);

            User::where('timezone', $zone)->where('status', UserStatus::Active)
                ->whereIn('id', $studied($today->subDays(self::ACTIVE_DAYS)->toDateString()))
                ->whereNotIn('id', $studied($today->toDateString()))
                ->eachById(fn (User $user) => StudyReminderDue::dispatch($user->id, $this->progress->streak($user)));
        }
    }
}
