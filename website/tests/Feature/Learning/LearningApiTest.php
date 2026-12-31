<?php

namespace Tests\Feature\Learning;

use App\Models\User;
use App\Modules\Assessment\Enums\QuestionType;
use App\Modules\Learning\Models\LessonProgress;
use App\Modules\Learning\Models\UserVocabulary;
use App\Modules\Learning\Services\ProgressReader;
use App\Modules\Subscription\Models\UserEntitlement;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\Support\BuildsCourses;
use Tests\TestCase;

class LearningApiTest extends TestCase
{
    use BuildsCourses, RefreshDatabase;

    private function signIn(): User
    {
        $user = $this->student();
        Sanctum::actingAs($user);

        return $user;
    }

    /** Layanan yang menyimpan hasil baca hanya hidup selama satu permintaan. */
    private function nextRequest(): void
    {
        $this->app?->forgetScopedInstances();
    }

    public function test_guests_see_the_catalogue_but_not_lessons(): void
    {
        $course = $this->course();
        $lesson = $this->lesson($course);
        $this->course(['title' => 'Draf', 'status' => 'draft']);

        $this->getJson('/api/v1/cefr-levels')->assertOk()->assertJsonCount(6, 'data')
            ->assertJsonCount(1, 'data.0.courses')->assertJsonPath('data.0.courses.0.id', $course->public_id);
        $this->getJson('/api/v1/courses?level=A1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.progress', null);
        $this->getJson("/api/v1/courses/{$course->public_id}")->assertOk()
            ->assertJsonPath('data.modules.0.lessons.0.id', $lesson->public_id);
        $this->getJson("/api/v1/lessons/{$lesson->public_id}")->assertUnauthorized();
    }

    public function test_a_lesson_is_visible_only_when_everything_above_it_is_published(): void
    {
        $this->signIn();
        $lesson = $this->lesson();
        $url = "/api/v1/lessons/{$lesson->public_id}";
        $this->getJson($url)->assertOk();

        $module = $lesson->module()->firstOrFail();
        $course = $module->course()->firstOrFail();

        foreach ([$lesson, $module, $course] as $model) {
            foreach (['draft', 'archived'] as $status) {
                $model->update(['status' => $status]);
                $this->getJson($url)->assertNotFound();
            }
            $model->update(['status' => 'published']);
        }

        $this->level()->update(['is_active' => false]);
        $this->getJson($url)->assertNotFound();
    }

    public function test_people_without_the_learning_permission_are_refused(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/lessons/'.$this->lesson()->public_id)->assertForbidden();
    }

    public function test_progress_is_saved_and_repeating_a_lesson_is_safe(): void
    {
        $user = $this->signIn();
        $course = $this->course();
        [$first] = [$this->lesson($course), $this->lesson($course)];

        $this->getJson("/api/v1/lessons/{$first->public_id}")->assertOk()->assertJsonPath('data.is_completed', false);
        $this->nextRequest();
        $this->postJson("/api/v1/lessons/{$first->public_id}/complete")->assertOk()
            ->assertJsonPath('data.course_progress', ['completed' => 1, 'total' => 2, 'percent' => 50]);
        $completedAt = LessonProgress::firstOrFail()->first_completed_at;

        $this->travel(2)->days();
        $this->nextRequest();
        $this->postJson("/api/v1/lessons/{$first->public_id}/complete")->assertOk()->assertJsonPath('data.times_completed', 2);
        $this->assertEquals($completedAt, LessonProgress::firstOrFail()->first_completed_at);

        $this->nextRequest();
        $this->getJson('/api/v1/learning/progress')->assertOk()
            ->assertJsonPath('data.summary.lessons_completed', 1)
            ->assertJsonPath('data.courses.0.progress.percent', 50);
        $this->assertDatabaseHas('course_enrollments', ['user_id' => $user->id, 'status' => 'active', 'completed_at' => null]);
    }

    public function test_finishing_every_lesson_finishes_the_course(): void
    {
        $user = $this->signIn();
        $lesson = $this->lesson();
        $this->postJson("/api/v1/lessons/{$lesson->public_id}/complete")->assertOk();

        $this->assertDatabaseHas('course_enrollments', ['user_id' => $user->id, 'status' => 'completed']);
        $this->nextRequest();
        $this->getJson('/api/v1/learning/dashboard')->assertOk()->assertJsonPath('data.next_lesson', null);
    }

    public function test_the_dashboard_continues_with_the_next_open_lesson(): void
    {
        $this->signIn();
        $course = $this->course();
        [$first, $second, $third] = [$this->lesson($course), $this->lesson($course), $this->lesson($course)];

        $this->postJson("/api/v1/lessons/{$first->public_id}/complete")->assertOk();
        $this->nextRequest();
        $this->getJson('/api/v1/learning/dashboard')->assertOk()
            ->assertJsonPath('data.next_lesson.id', $second->public_id)
            ->assertJsonPath('data.recommended_lessons.0.id', $third->public_id)
            ->assertJsonPath('data.activities.0.title', $first->title)
            ->assertJsonPath('data.summary.streak_days', 1);
    }

    public function test_premium_lessons_need_an_entitlement_except_the_first(): void
    {
        $user = $this->signIn();
        $course = $this->course(['access_tier' => 'premium']);
        [$first, $second] = [$this->lesson($course), $this->lesson($course)];
        $url = "/api/v1/lessons/{$second->public_id}";

        $this->getJson("/api/v1/lessons/{$first->public_id}")->assertOk();
        $this->nextRequest();
        $this->getJson($url)->assertForbidden()->assertJsonPath('error.code', 'entitlement_required');
        $this->postJson("$url/complete")->assertForbidden();

        $entitlement = UserEntitlement::create([
            'user_id' => $user->id, 'feature_code' => 'lessons.premium', 'value' => true,
            'source_type' => 'admin', 'starts_at' => now(), 'ends_at' => now()->addDay(),
        ]);
        $this->nextRequest();
        $this->getJson($url)->assertOk();

        $this->travelTo($entitlement->ends_at?->addSecond());
        $this->nextRequest();
        $this->getJson($url)->assertForbidden();
    }

    public function test_a_lesson_can_require_a_passed_exercise(): void
    {
        $this->signIn();
        $lesson = $this->lesson(attributes: ['completion_rule' => ['type' => 'exercise_passed', 'min_percent' => 60]]);
        $exercise = $this->exercise($lesson);
        $this->question($exercise, QuestionType::TrueFalse, ['correct' => true]);

        $this->postJson("/api/v1/lessons/{$lesson->public_id}/complete")->assertConflict()->assertJsonPath('error.code', 'exercise_not_passed');

        foreach ([false, true] as $value) {
            $attempt = $this->postJson("/api/v1/exercises/{$exercise->public_id}/start")->assertCreated()->json('data');
            $this->postJson("/api/v1/exercise-attempts/{$attempt['id']}/submit", [
                'answers' => [$attempt['questions'][0]['id'] => ['value' => $value]],
            ])->assertOk();
            $this->assertSame($value ? 1 : 0, LessonProgress::whereNotNull('first_completed_at')->count());
        }
    }

    public function test_reported_study_time_is_limited_by_real_time(): void
    {
        $this->freezeTime();
        $this->signIn();
        $lesson = $this->lesson();
        $report = fn (int $seconds) => $this->postJson('/api/v1/learning/activities', ['lesson_id' => $lesson->public_id, 'seconds' => $seconds])
            ->assertOk()->json('data.accepted_seconds');

        $this->getJson("/api/v1/lessons/{$lesson->public_id}")->assertOk();
        $this->travel(30)->seconds();
        $this->assertSame(30, $report(3600));
        $this->assertSame(0, $report(60));
        // Redis mengembalikan angka sebagai string, berbeda dari cache memori di pengujian.
        $clock = 'learning:study-clock:'.auth()->id();
        $this->assertIsInt(Cache::get($clock));
        Cache::put($clock, (string) Cache::get($clock));
        $this->travel(1)->hours();
        $this->assertSame(120, $report(3600));

        $this->assertSame(150, (int) LessonProgress::firstOrFail()->seconds_spent);
        $this->getJson('/api/v1/learning/progress')->assertJsonPath('data.summary.seconds_total', 150);
    }

    public function test_the_streak_follows_the_learners_own_calendar(): void
    {
        $user = $this->signIn();
        $lesson = $this->lesson();
        $complete = function (string $time) use ($lesson): void {
            $this->travelTo(CarbonImmutable::parse($time, 'Asia/Jakarta'));
            $this->nextRequest();
            $this->postJson("/api/v1/lessons/{$lesson->public_id}/complete")->assertOk();
        };
        $streak = fn () => app(ProgressReader::class)->streak($user);

        // 00:30 di Jakarta masih tanggal sebelumnya menurut UTC.
        $complete('2026-03-01 23:30');
        $complete('2026-03-02 00:30');
        $complete('2026-03-03 08:00');
        $this->assertSame(3, $streak());

        $this->travelTo(CarbonImmutable::parse('2026-03-04 20:00', 'Asia/Jakarta'));
        $this->assertSame(3, $streak());
        $this->travelTo(CarbonImmutable::parse('2026-03-05 00:01', 'Asia/Jakarta'));
        $this->assertSame(0, $streak());

        $user->update(['timezone' => 'America/New_York']);
        $this->travelTo(CarbonImmutable::parse('2026-03-03 09:00', 'Asia/Jakarta'));
        $this->assertSame(3, $streak());
    }

    public function test_vocabulary_moves_through_the_review_boxes(): void
    {
        $this->freezeSecond();
        $user = $this->signIn();
        $lesson = $this->lesson();
        $word = $this->word('Haus', $lesson);
        $this->word('Baum');
        $review = fn (bool $correct) => $this->postJson("/api/v1/vocabularies/{$word->public_id}/review", ['correct' => $correct])->assertOk()->json('data.box');

        $this->getJson('/api/v1/vocabularies?list=learned')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson("/api/v1/lessons/{$lesson->public_id}/complete")->assertOk();
        $this->getJson('/api/v1/vocabularies?list=learned')->assertJsonCount(1, 'data')->assertJsonPath('data.0.german', 'Haus');
        $this->getJson('/api/v1/vocabularies/practice')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/vocabularies/review')->assertJsonCount(0, 'data');

        // Latihan sebelum jatuh tempo tidak menaikkan kotak.
        $this->assertSame(1, $review(true));

        foreach ([1 => 2, 2 => 3, 4 => 4, 8 => 5, 16 => 5] as $days => $box) {
            $this->travel($days)->days();
            $this->getJson('/api/v1/vocabularies/review')->assertJsonCount(1, 'data');
            $this->assertSame($box, $review(true));
        }

        $this->assertSame(1, $review(false));
        $this->assertEquals(now()->addDay(), UserVocabulary::where('user_id', $user->id)->firstOrFail()->next_review_at);
    }

    public function test_saved_and_favourite_words_are_personal(): void
    {
        $this->signIn();
        $word = $this->word('Haus');
        $this->putJson("/api/v1/vocabularies/{$word->public_id}/saved", ['is_saved' => true, 'is_favorite' => true])
            ->assertOk()->assertJson(['data' => ['is_saved' => true, 'is_favorite' => true]]);
        $this->getJson('/api/v1/vocabularies?list=saved')->assertJsonCount(1, 'data')->assertJsonPath('data.0.is_favorite', true);
        $this->putJson("/api/v1/vocabularies/{$word->public_id}/saved", ['is_saved' => false])->assertJsonPath('data.is_favorite', true);
        $this->getJson('/api/v1/vocabularies?list=saved')->assertJsonCount(0, 'data');

        $this->signIn();
        $this->getJson('/api/v1/vocabularies?list=favorite')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/vocabularies')->assertJsonPath('data.0.is_favorite', false);
    }

    public function test_schon_and_schoen_can_both_exist(): void
    {
        $this->signIn();
        $this->word('schon');
        $this->word('schön');

        // Tanpa papan ketik Jerman, siswa tetap harus menemukan kata yang benar.
        $this->getJson('/api/v1/vocabularies?search=schon')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_the_level_can_be_chosen(): void
    {
        $this->signIn();
        $this->putJson('/api/v1/learning/level', ['level' => 'B1'])->assertOk()->assertJsonPath('data.current_level', 'B1');
        $this->putJson('/api/v1/learning/level', ['level' => 'Z9'])->assertUnprocessable();
    }
}
