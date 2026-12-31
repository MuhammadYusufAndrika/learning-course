<?php

namespace Tests\Feature\Analytics;

use App\Models\User;
use App\Modules\Analytics\Actions\SyncRewards;
use App\Modules\Analytics\Events\AchievementEarned;
use App\Modules\Analytics\Models\Achievement;
use App\Modules\Analytics\Models\LearningStreak;
use App\Modules\Analytics\Models\UserAchievement;
use App\Modules\Analytics\Models\UserXp;
use App\Modules\Analytics\Models\XpTransaction;
use App\Modules\Analytics\Support\XpLevel;
use App\Modules\Assessment\Enums\QuestionType;
use App\Modules\Identity\Events\AccountPurged;
use App\Modules\Learning\Actions\RecordActivity;
use App\Modules\Learning\Contracts\LearningHistory;
use App\Modules\Learning\Contracts\Rewards;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Learning\Models\LearningActivity;
use App\Modules\Learning\Models\UserVocabulary;
use App\Modules\Learning\Services\LearningHistoryReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\Support\BuildsCourses;
use Tests\TestCase;

class RewardsTest extends TestCase
{
    use BuildsCourses, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10 08:00:00');
        $this->user = $this->student();
        $this->user->profile()->create(['daily_goal_minutes' => 10]);
        Sanctum::actingAs($this->user);
    }

    private function record(ActivityType $type, int $subject = 1, int $seconds = 0): void
    {
        app(RecordActivity::class)->handle($this->user, $type, $type->value, $subject, $seconds);
    }

    /** @return array<string, int> */
    private function xp(): array
    {
        return XpTransaction::where('user_id', $this->user->id)->orderBy('id')->get()->groupBy(fn (XpTransaction $row) => $row->reason->value)
            ->map(fn ($rows) => (int) $rows->sum('amount'))->all();
    }

    public function test_a_lesson_gives_xp_and_an_achievement_only_once(): void
    {
        $course = $this->course();
        $lesson = $this->lesson($course);
        $this->lesson($course);

        $this->postJson("/api/v1/lessons/{$lesson->public_id}/complete")->assertOk()->assertJsonPath('data.xp_earned', 40);
        $this->assertSame(['lesson_completed' => 20, 'achievement' => 20], $this->xp());

        $this->travel(1)->days();
        app()->forgetScopedInstances();
        $this->postJson("/api/v1/lessons/{$lesson->public_id}/complete")->assertOk()->assertJsonPath('data.xp_earned', 0);
        $this->assertSame(40, UserXp::where('user_id', $this->user->id)->value('total_xp'));
    }

    public function test_the_achievement_page_shows_progress(): void
    {
        $course = $this->course();
        $lesson = $this->lesson($course);
        $this->lesson($course);
        $this->postJson("/api/v1/lessons/{$lesson->public_id}/complete")->assertOk();

        $data = $this->getJson('/api/v1/achievements')->assertOk()
            ->assertJsonPath('data.summary', [
                'xp' => 40, 'xp_today' => 40, 'xp_level' => 1, 'level_starts_at' => 0, 'next_level_at' => 100,
                'longest_streak_days' => 1, 'achievements_earned' => 1,
            ])
            ->assertJsonPath('data.achievements.0.name', 'Lesson Pertama')
            ->assertJsonPath('data.achievements.0.earned_at', '2026-03-10T08:00:00Z')->json('data.achievements');
        $this->assertCount(8, $data);
        $level = collect($data)->firstWhere('name', 'Tamat A1');
        $this->assertSame([1, 2, null], [$level['current'], $level['target'], $level['earned_at']]);

        $this->getJson('/api/v1/learning/dashboard')->assertJsonPath('data.rewards.xp', 40);
        $this->getJson('/api/v1/learning/progress')->assertJsonPath('data.rewards.xp_level', 1);
    }

    public function test_finishing_a_level_counts_all_its_lessons(): void
    {
        Event::fake([AchievementEarned::class]);
        $lesson = $this->lesson();
        $this->postJson("/api/v1/lessons/{$lesson->public_id}/complete")->assertJsonPath('data.xp_earned', 20 + 20 + 200);
        Event::assertDispatched(AchievementEarned::class, fn (AchievementEarned $event) => $event->name === 'Tamat A1' && $event->xp === 200);
    }

    public function test_exercises_and_tests_report_their_xp(): void
    {
        $exercise = $this->exercise();
        $this->question($exercise, QuestionType::TrueFalse, ['correct' => true]);
        $attempt = $this->postJson("/api/v1/exercises/{$exercise->public_id}/start")->json('data.id');
        $this->postJson("/api/v1/exercise-attempts/$attempt/submit", ['answers' => []])->assertOk()->assertJsonPath('meta.xp_earned', 10);

        $this->bank($assessment = $this->assessment(), 2);
        $attempt = $this->postJson("/api/v1/assessments/{$assessment->public_id}/attempts")->json('data.id');
        $this->postJson("/api/v1/assessment-attempts/$attempt/submit", ['answers' => []])->assertOk()->assertJsonPath('meta.xp_earned', 30);
        $this->assertSame(['exercise_completed' => 10, 'assessment_completed' => 30], $this->xp());
    }

    public function test_the_daily_goal_is_rewarded_once_a_day(): void
    {
        $this->record(ActivityType::StudyTime, 1, 599);
        $this->assertSame([], $this->xp());
        $this->record(ActivityType::StudyTime, 2, 1);
        $this->record(ActivityType::StudyTime, 2, 60);
        $this->assertSame(['daily_goal' => 10], $this->xp());

        $this->travel(1)->days();
        $this->record(ActivityType::StudyTime, 1, 700);
        $this->assertSame(['daily_goal' => 20], $this->xp());
    }

    public function test_reviewing_words_gives_no_xp_but_can_complete_an_achievement(): void
    {
        for ($i = 0; $i < 50; $i++) {
            UserVocabulary::create(['user_id' => $this->user->id, 'vocabulary_id' => $this->word("Wort $i")->id, 'box' => 5]);
        }

        app(RecordActivity::class)->handle($this->user, ActivityType::VocabularyReviewed);
        $this->assertSame(['achievement' => 100], $this->xp());
    }

    public function test_streaks_are_kept_as_history(): void
    {
        $days = 0;

        foreach ([1, 1, 1, 1, 1, 1, 3, 1] as $pause) {
            $this->record(ActivityType::ConversationCompleted, ++$days);
            $this->travel($pause)->days();
        }

        $this->assertSame([['2026-03-10', '2026-03-16', 7], ['2026-03-19', '2026-03-19', 1]], LearningStreak::orderBy('started_on')->get()
            ->map(fn (LearningStreak $row) => [$row->started_on, $row->last_active_on, $row->length])->all());
        $this->assertSame(7, app(Rewards::class)->summary($this->user)['longest_streak_days']);
        $this->assertTrue(UserAchievement::where('achievement_id', Achievement::where('code', 'streak_7')->value('id'))->exists());
    }

    public function test_history_from_before_this_feature_is_rewarded_without_notices(): void
    {
        LearningActivity::withoutEvents(function (): void {
            foreach (['2026-02-01', '2026-02-02', '2026-02-02'] as $i => $date) {
                LearningActivity::create([
                    'user_id' => $this->user->id, 'type' => 'conversation_completed', 'subject_type' => 'ai_session', 'subject_id' => $i + 1,
                    'seconds' => 300, 'occurred_at' => "$date 09:00:00", 'local_date' => $date,
                ]);
            }
        });
        Event::fake([AchievementEarned::class]);

        app(SyncRewards::class)->everyone();
        $this->artisan('rewards:sync')->assertSuccessful();

        Event::assertNotDispatched(AchievementEarned::class);
        $this->assertSame(['conversation_completed' => 60, 'daily_goal' => 10, 'achievement' => 20], $this->xp());
        $this->assertSame('2026-02-01 09:00:00', (string) XpTransaction::orderBy('created_at')->firstOrFail()->created_at);
        $this->assertSame(2, LearningStreak::firstOrFail()->length);
    }

    public function test_a_failure_here_does_not_break_learning_and_is_made_up_for_later(): void
    {
        $lesson = $this->lesson();
        $this->mock(LearningHistory::class)->shouldReceive('finished')->andThrow(new RuntimeException('down'));
        $this->postJson("/api/v1/lessons/{$lesson->public_id}/complete")->assertOk()->assertJsonPath('data.xp_earned', 0);
        $this->app->offsetUnset(LearningHistory::class);
        $this->app->bind(LearningHistory::class, LearningHistoryReader::class);

        $this->record(ActivityType::ExerciseSubmitted);
        $this->assertSame(20, $this->xp()['lesson_completed']);
    }

    public function test_an_achievement_stopped_by_an_admin_stays_with_its_owners(): void
    {
        $this->record(ActivityType::ConversationCompleted);
        Achievement::query()->update(['is_active' => false]);
        $this->assertSame(['Percakapan Pertama'], array_column($this->getJson('/api/v1/achievements')->json('data.achievements'), 'name'));
    }

    public function test_a_purged_account_leaves_nothing(): void
    {
        $this->record(ActivityType::ConversationCompleted);
        AccountPurged::dispatch($this->user->id);

        foreach (['user_xp', 'xp_transactions', 'user_achievements', 'learning_streaks'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_each_xp_level_needs_a_hundred_more_than_the_last(): void
    {
        foreach ([0 => [1, 0, 100], 99 => [1, 0, 100], 100 => [2, 100, 300], 299 => [2, 100, 300], 300 => [3, 300, 600], 1000 => [5, 1000, 1500]] as $xp => $expected) {
            $level = XpLevel::of($xp);
            $this->assertSame($expected, [$level->level, $level->startsAt, $level->endsAt]);
        }
    }
}
