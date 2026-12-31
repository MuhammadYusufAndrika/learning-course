<?php

namespace App\Modules\Assessment;

use App\Modules\Assessment\Actions\FinishAssessmentAttempt;
use App\Modules\Assessment\Contracts\PracticeHistory;
use App\Modules\Assessment\Enums\AttemptStatus;
use App\Modules\Assessment\Models\AssessmentAttempt;
use App\Modules\Assessment\Services\PracticeCatalogService;
use App\Modules\Assessment\Services\PracticeHistoryReader;
use App\Modules\Learning\Contracts\PracticeCatalog;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

class AssessmentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PracticeCatalog::class, PracticeCatalogService::class);
        $this->app->bind(PracticeHistory::class, PracticeHistoryReader::class);
    }

    public function boot(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->call(self::closeExpired(...))->name('assessment:close-expired')
                ->everyFiveMinutes()->withoutOverlapping()->onOneServer();
        });
    }

    /** Menilai attempt yang ditinggalkan, supaya hasilnya muncul walau siswa tidak kembali. */
    public static function closeExpired(): void
    {
        AssessmentAttempt::where('status', AttemptStatus::InProgress)
            ->where('deadline_at', '<', now()->subSeconds(AssessmentAttempt::GRACE_SECONDS))
            ->eachById(fn (AssessmentAttempt $attempt) => app(FinishAssessmentAttempt::class)->handle($attempt), 100);
    }
}
