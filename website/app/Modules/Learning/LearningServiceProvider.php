<?php

namespace App\Modules\Learning;

use App\Modules\Learning\Actions\RemindLearners;
use App\Modules\Learning\Contracts\LearningGateway;
use App\Modules\Learning\Contracts\LearningHistory;
use App\Modules\Learning\Services\LearningGatewayService;
use App\Modules\Learning\Services\LearningHistoryReader;
use App\Modules\Learning\Services\LessonAccess;
use App\Modules\Learning\Services\LevelCatalog;
use App\Modules\Learning\Services\ProgressReader;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

class LearningServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Menyimpan hasil baca selama satu permintaan, supaya resource tidak mengulang query.
        $this->app->scoped(ProgressReader::class);
        $this->app->scoped(LessonAccess::class);
        $this->app->scoped(LevelCatalog::class);
        $this->app->bind(LearningGateway::class, LearningGatewayService::class);
        $this->app->bind(LearningHistory::class, LearningHistoryReader::class);
    }

    public function boot(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->call(fn () => app(RemindLearners::class)->handle())
                ->name('learning:remind')->hourly()->withoutOverlapping(30)->onOneServer();
        });
    }
}
