<?php

namespace App\Modules\Analytics;

use App\Modules\Analytics\Actions\SyncRewards;
use App\Modules\Analytics\Console\SyncRewardsCommand;
use App\Modules\Analytics\Models\LearningStreak;
use App\Modules\Analytics\Models\UserAchievement;
use App\Modules\Analytics\Models\UserXp;
use App\Modules\Analytics\Models\XpTransaction;
use App\Modules\Analytics\Services\RewardsReader;
use App\Modules\Identity\Events\AccountPurged;
use App\Modules\Learning\Contracts\Rewards;
use App\Modules\Learning\Events\ActivityRecorded;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AnalyticsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Rewards::class, RewardsReader::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SyncRewardsCommand::class]);
        }

        // Langsung, bukan lewat queue, supaya XP sudah tampil di halaman berikutnya. Kegiatan belajarnya sendiri
        // sudah tersimpan, jadi kegagalan di sini dicatat saja dan hadiahnya menyusul pada kegiatan berikutnya.
        Event::listen(fn (ActivityRecorded $event) => rescue(fn () => app(SyncRewards::class)->after($event)));

        Event::listen(function (AccountPurged $event): void {
            foreach ([XpTransaction::class, UserXp::class, UserAchievement::class, LearningStreak::class] as $model) {
                $model::query()->where('user_id', $event->userId)->delete();
            }
        });
    }
}
