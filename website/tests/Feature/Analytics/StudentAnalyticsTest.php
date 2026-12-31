<?php

namespace Tests\Feature\Analytics;

use App\Models\User;
use App\Modules\Assessment\Enums\QuestionType;
use App\Modules\Learning\Models\LearningActivity;
use App\Modules\Learning\Models\UserVocabulary;
use App\Modules\Subscription\Actions\RevisePlan;
use App\Modules\Subscription\Models\SubscriptionPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Laravel\Sanctum\Sanctum;
use Tests\Support\BuildsCourses;
use Tests\TestCase;

class StudentAnalyticsTest extends TestCase
{
    use BuildsCourses, RefreshDatabase;

    private const string URL = '/api/v1/learning/analytics';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10 08:00:00');
        $this->user = $this->student();
        $this->user->profile()->create(['daily_goal_minutes' => 20]);
        Sanctum::actingAs($this->user);
    }

    private function unlock(): void
    {
        app(RevisePlan::class)->handle(SubscriptionPlan::FREE, [], ['analytics' => true]);
    }

    private function study(string $date, int $seconds): void
    {
        LearningActivity::create(['user_id' => $this->user->id, 'type' => 'study_time', 'seconds' => $seconds, 'occurred_at' => "$date 04:00:00", 'local_date' => $date]);
    }

    public function test_the_free_plan_sees_the_last_seven_days_without_details(): void
    {
        $this->study('2026-03-03', 900);
        $this->study('2026-03-04', 60);
        $this->study('2026-03-10', 120);
        $this->study('2026-03-10', 30);

        $data = $this->getJson(self::URL.'?days=90')->assertOk()->json('data');
        $this->assertSame([7, [7], false, 1200, null], [$data['range'], $data['ranges'], $data['is_full'], $data['daily_goal_seconds'], $data['details']]);
        $this->assertSame(['date' => '2026-03-04', 'seconds' => 60], $data['days'][0]);
        $this->assertSame(['date' => '2026-03-10', 'seconds' => 150], $data['days'][6]);
        $this->assertSame([210, 2], [$data['totals']['seconds'], $data['totals']['active_days']]);
        $this->getJson(self::URL.'?days=8')->assertUnprocessable();
    }

    public function test_the_page_shows_the_same_report(): void
    {
        $this->app['auth']->forgetGuards();
        $this->get('/learn/analytics')->assertRedirect('/login');
        $this->actingAs($this->user, 'web')->get('/learn/analytics?days=30')
            ->assertInertia(fn (AssertableInertia $page) => $page->component('learn/analytics')->where('range', 7)->where('details', null)->has('days', 7));
    }

    public function test_full_analytics_shows_weak_points(): void
    {
        $this->unlock();

        foreach (['Artikel' => ['correct' => true], 'Verben' => ['correct' => false]] as $title => $key) {
            $exercise = $this->exercise(null, ['title' => $title]);
            $this->question($exercise, QuestionType::TrueFalse, $key);
            $attempt = $this->postJson("/api/v1/exercises/{$exercise->public_id}/start")->json('data');
            $this->postJson("/api/v1/exercise-attempts/{$attempt['id']}/submit", ['answers' => [$attempt['questions'][0]['id'] => ['value' => true]]])->assertOk();
        }

        UserVocabulary::create(['user_id' => $this->user->id, 'vocabulary_id' => $this->word('Haus')->id, 'box' => 2]);
        $data = $this->getJson(self::URL)->assertOk()->json('data');
        $this->assertSame([30, true, 2], [$data['range'], $data['is_full'], $data['totals']['exercises']]);
        $this->assertSame([['Verben', 0, 1], ['Artikel', 100, 1]], array_map(fn (array $row) => [$row['title'], $row['percent'], $row['attempts']], $data['details']['grammar']));
        $this->assertSame([['type' => 'grammar_quiz', 'percent' => 50, 'attempts' => 2]], $data['details']['exercise_types']);
        $this->assertSame([0, 1, 0, 0, 0], $data['details']['vocabulary_boxes']);
        $this->assertSame([[], []], [$data['details']['assessments'], $data['details']['skills']]);
    }
}
