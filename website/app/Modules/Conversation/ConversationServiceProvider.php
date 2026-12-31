<?php

namespace App\Modules\Conversation;

use App\Modules\Conversation\Actions\ConnectConversation;
use App\Modules\Conversation\Actions\EndConversation;
use App\Modules\Conversation\Contracts\ConversationHistory;
use App\Modules\Conversation\Enums\EndReason;
use App\Modules\Conversation\Enums\SessionStatus;
use App\Modules\Conversation\Models\AiSession;
use App\Modules\Conversation\Services\ConversationAccess;
use App\Modules\Conversation\Services\ConversationHistoryReader;
use App\Modules\Conversation\Services\TranscriptEraser;
use App\Modules\Identity\Events\AccountPurged;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class ConversationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ConversationAccess::class);
        $this->app->bind(ConversationHistory::class, ConversationHistoryReader::class);
    }

    public function boot(): void
    {
        Event::listen(fn (AccountPurged $event) => app(TranscriptEraser::class)->eraseUser($event->userId));

        // Memulai percakapan memakai layanan berbayar, jadi dibatasi lebih ketat dari API lain.
        RateLimiter::for('ai-start', fn (Request $request) => Limit::perMinute(6)
            ->by($request->route()?->getName().'|'.$request->user()?->getAuthIdentifier()));

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->call(self::sweep(...))->name('conversation:sweep')
                ->everyFifteenSeconds()->withoutOverlapping(5)->onOneServer();
            $schedule->call(fn () => app(TranscriptEraser::class)->eraseExpired())
                ->name('conversation:erase-expired')->daily()->onOneServer();
        });
    }

    /** Pengaman untuk klien yang menghilang dan proses yang mati di tengah jalan. */
    public static function sweep(): void
    {
        $end = app(EndConversation::class);
        $lost = now()->subSeconds(config()->integer('ai.conversation.lost_after_seconds'));

        AiSession::withTrashed()->where('status', SessionStatus::Active)
            ->where(fn ($query) => $query->where('deadline_at', '<=', now())->orWhere('last_seen_at', '<', $lost))
            ->eachById(fn (AiSession $session) => $end->handle(
                $session, $session->isPastDeadline() ? EndReason::TimeLimit : EndReason::ConnectionLost,
            ));

        AiSession::withTrashed()->where('status', SessionStatus::Ending)->where('updated_at', '<', now()->subMinutes(2))
            ->eachById(fn (AiSession $session) => $end->finish($session));

        AiSession::withTrashed()->where('status', SessionStatus::Initializing)->where('updated_at', '<', now()->subMinutes(2))
            ->eachById(fn (AiSession $session) => app(ConnectConversation::class)->fail($session, 'The server stopped while connecting.'));

        AiSession::where('status', SessionStatus::Created)->where('created_at', '<', now()->subHour())
            ->update(['status' => SessionStatus::Canceled]);
    }
}
