<?php

namespace Tests\Feature\Admin;

use App\Models\MediaFile;
use App\Models\User;
use App\Modules\Administration\Models\AuditLog;
use App\Modules\Analytics\Models\Achievement;
use App\Modules\Assessment\Enums\QuestionType;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\Exercise;
use App\Modules\Identity\Actions\SyncRolesAndPermissions;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Learning\Events\NewCourseAvailable;
use App\Modules\Learning\Jobs\AnnounceCourse;
use App\Modules\Learning\Models\CefrLevel;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\GrammarTopic;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\UserVocabulary;
use App\Modules\Learning\Models\Vocabulary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\BuildsCourses;
use Tests\TestCase;

class ContentTest extends TestCase
{
    use BuildsCourses, RefreshDatabase;

    private const array COURSE = ['level' => 'A1', 'title' => 'Dasar', 'description' => 'Mulai', 'access_tier' => 'free', 'sort_order' => 0];

    private const array LESSON = ['title' => 'Salam', 'content_type' => 'mixed', 'access_tier' => 'free', 'completion_type' => 'viewed'];

    private function signIn(RoleCode $role = RoleCode::ContentAdmin): User
    {
        $user = User::factory()->withTwoFactor()->withRole($role)->create();
        $this->actingAs($user);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return TestResponse<Response>
     */
    private function save(string $type, Course|Lesson|Exercise|Assessment|Vocabulary|CefrLevel $record, array $data): TestResponse
    {
        return $this->put("/admin/content/$type/{$record->getRouteKey()}", ['version' => $record->refresh()->updated_at?->toIso8601String(), ...$data]);
    }

    /** @return array<string, mixed> */
    private function choice(string $prompt = 'Artikel?'): array
    {
        return ['type' => 'multiple_choice', 'prompt' => $prompt, 'weight' => 1, 'options' => [
            ['label' => 'der', 'is_correct' => true], ['label' => 'die', 'is_correct' => false],
        ]];
    }

    public function test_an_admin_builds_and_publishes_a_course_that_students_can_open(): void
    {
        $this->signIn();
        $this->post('/admin/content/courses', self::COURSE)->assertSessionHasNoErrors();
        $course = Course::firstOrFail();
        $this->post('/admin/content/modules', ['parent' => $course->public_id, 'title' => 'Modul'])->assertSessionHasNoErrors();
        $module = $course->modules()->firstOrFail();
        $this->put("/admin/content/courses/{$course->public_id}/status", ['status' => 'published', 'with_children' => true])
            ->assertSessionHasErrors('status');

        $word = $this->word('Hallo');
        $topic = GrammarTopic::create(['cefr_level_id' => $this->level()->id, 'title' => 'sein', 'explanation' => []]);
        $this->post('/admin/content/lessons', [...self::LESSON, 'parent' => $module->public_id, 'contents' => [
            ['type' => 'rich_text', 'source' => "# Salam\n\nHalo **dunia**"],
            ['type' => 'vocabulary_list', 'words' => [$word->public_id]],
            ['type' => 'grammar', 'grammar' => $topic->public_id],
            ['type' => 'dialogue', 'lines' => [
                ['speaker' => 'A', 'german' => 'Hallo!', 'translation' => 'Halo!'], ['speaker' => 'B', 'german' => 'Tag!', 'translation' => 'Hai!'],
            ]],
        ]])->assertSessionHasNoErrors();
        $lesson = Lesson::firstOrFail();
        $this->post('/admin/content/exercises', [
            'parent' => $lesson->public_id, 'title' => 'Kuis', 'type' => 'multiple_choice', 'access_tier' => 'free', 'questions' => [$this->choice()],
        ])->assertSessionHasNoErrors();

        $this->get("/admin/content/lessons/{$lesson->public_id}/preview")->assertOk();
        $this->assertNull(Course::visible()->first());
        $this->put("/admin/content/courses/{$course->public_id}/status", ['status' => 'published', 'with_children' => true])->assertSessionHasNoErrors();
        $this->assertNotNull($course->refresh()->published_at);

        $data = $this->actingAs($this->student(), 'sanctum')->getJson("/api/v1/lessons/{$lesson->public_id}")->assertOk()->json('data');
        $this->assertSame(['rich_text', 'vocabulary_list', 'grammar', 'dialogue'], array_column($data['contents'], 'type'));
        $this->assertSame('heading', $data['contents'][0]['body']['blocks'][0]['type']);
        $this->assertSame('Hallo', $data['contents'][1]['body']['items'][0]['german']);
        $this->assertSame('sein', $data['contents'][2]['body']['topic']['title']);
        $this->assertSame(1, $data['exercises'][0]['question_count']);
    }

    public function test_what_the_form_shows_can_be_saved_unchanged(): void
    {
        $this->signIn();
        $lesson = $this->lesson();
        $this->save('lessons', $lesson, [...self::LESSON, 'contents' => [
            ['type' => 'rich_text', 'title' => 'Judul', 'source' => "Teks\n\n- satu\n- dua"],
            ['type' => 'example_sentences', 'sentences' => [['german' => 'Ich bin.', 'translation' => 'Saya.', 'note' => null]]],
            ['type' => 'video', 'youtube_id' => 'dQw4w9WgXcQ'],
        ]])->assertSessionHasNoErrors();
        $before = $lesson->contents()->get(['type', 'title', 'body'])->toArray();

        $values = [];
        $this->get("/admin/content/lessons/{$lesson->public_id}/edit")->assertOk()
            ->assertInertia(function (AssertableInertia $page) use (&$values): void {
                $values = $page->toArray()['props']['values'];
            });
        $this->save('lessons', $lesson, (array) $values)->assertSessionHasNoErrors();

        $this->assertSame($before, $lesson->contents()->get(['type', 'title', 'body'])->toArray());
        $this->assertCount(3, $before);
    }

    public function test_published_content_must_stay_complete(): void
    {
        $this->signIn();
        $exercise = $this->exercise();
        $this->question($exercise, QuestionType::TrueFalse, ['correct' => true]);

        $this->save('exercises', $exercise, ['title' => 'Kosong', 'type' => 'grammar_quiz', 'access_tier' => 'free', 'questions' => []])
            ->assertSessionHasErrors('status');
        $this->assertSame(['Latihan', 1], [$exercise->refresh()->title, $exercise->questions()->count()]);
        $this->delete("/admin/content/exercises/{$exercise->public_id}")->assertSessionHasErrors('delete');

        $this->put("/admin/content/exercises/{$exercise->public_id}/status", ['status' => 'archived'])->assertSessionHasNoErrors();
        $this->delete("/admin/content/exercises/{$exercise->public_id}")->assertSessionHasNoErrors();
        $this->assertSoftDeleted($exercise);
    }

    public function test_editing_questions_keeps_the_ones_students_answered(): void
    {
        $this->signIn();
        $exercise = $this->exercise();
        $this->question($exercise, QuestionType::TrueFalse, ['correct' => true]);
        $this->question($exercise, QuestionType::TrueFalse, ['correct' => true]);
        [$first, $second] = $exercise->questions()->get()->all();
        $other = $this->exercise();
        $this->question($other, QuestionType::TrueFalse, ['correct' => true]);

        $this->save('exercises', $exercise, ['title' => 'Baru', 'type' => 'grammar_quiz', 'access_tier' => 'free', 'questions' => [
            [...$this->choice(), 'id' => $other->questions()->firstOrFail()->public_id],
            ['id' => $second->public_id, 'type' => 'true_false', 'prompt' => 'Diubah', 'is_true' => false, 'weight' => 2],
        ]])->assertSessionHasNoErrors();

        $this->assertSoftDeleted($first);
        $this->assertSame(['Diubah', 2, 1], [$second->refresh()->prompt, $second->weight, $second->sort_order]);
        $this->assertSame(2, $exercise->questions()->count());
        $this->assertSame('Soal', $other->questions()->firstOrFail()->prompt);
    }

    public function test_questions_that_cannot_be_answered_fairly_are_refused(): void
    {
        $this->signIn();
        $base = ['prompt' => 'Soal', 'weight' => 1];
        $this->post('/admin/content/exercises', ['title' => 'Kuis', 'type' => 'grammar_quiz', 'access_tier' => 'free', 'questions' => [
            [...$base, 'type' => 'multiple_choice', 'options' => [['label' => 'a'], ['label' => 'b']]],
            [...$base, 'type' => 'matching', 'pairs' => [['label' => 'a', 'match_key' => 'x'], ['label' => 'b', 'match_key' => 'X']]],
            [...$base, 'type' => 'sentence_arrangement', 'accepted' => ['Ich gehe heute.', 'Heute geht er']],
            [...$base, 'type' => 'fill_blank', 'accepted' => ['bin']],
        ]])->assertSessionHasErrors(['questions.0.options', 'questions.1.pairs', 'questions.2.accepted'])->assertSessionDoesntHaveErrors(['questions.3.accepted']);

        $this->post('/admin/content/exercises', ['title' => 'Kuis', 'type' => 'matching', 'access_tier' => 'free', 'questions' => [$this->choice()]])
            ->assertSessionHasErrors('questions.0.type');
        $this->post('/admin/content/exercises', ['title' => 'Kuis', 'type' => 'listening', 'access_tier' => 'free', 'questions' => [$this->choice()]])
            ->assertSessionHasErrors('questions.0.media');
        $this->assertSame(0, Exercise::count());
    }

    public function test_a_test_needs_enough_questions_before_publishing(): void
    {
        $this->signIn();
        $data = ['type' => 'placement', 'title' => 'Placement', 'time_limit_minutes' => 15, 'questions_per_attempt' => 4];
        $row = fn (string $level) => ['type' => 'true_false', 'level' => $level, 'prompt' => 'Soal', 'is_true' => true, 'weight' => 1];

        $this->post('/admin/content/assessments', [...$data, 'questions' => [[...$row('A1'), 'level' => null]]])->assertSessionHasErrors('questions.0.level');
        $this->post('/admin/content/assessments', [...$data, 'questions' => [$row('A1'), $row('A1'), $row('A2')]])->assertSessionHasNoErrors();
        $assessment = Assessment::firstOrFail();
        $url = "/admin/content/assessments/{$assessment->public_id}/status";
        $this->put($url, ['status' => 'published'])->assertSessionHasErrors('status');

        $this->save('assessments', $assessment, [...$data, 'questions' => [$row('A1'), $row('A1'), $row('A2'), $row('A2')]])->assertSessionHasNoErrors();
        $this->put($url, ['status' => 'published'])->assertSessionHasNoErrors();
    }

    public function test_a_module_test_belongs_to_its_course(): void
    {
        $this->signIn();
        $module = $this->lesson()->module()->firstOrFail();
        $this->post('/admin/content/assessments', [
            'type' => 'module', 'module' => $module->public_id, 'title' => 'Tes modul', 'time_limit_minutes' => 10,
            'questions_per_attempt' => 1, 'passing_score' => 70, 'access_tier' => 'free', 'questions' => [$this->choice()],
        ])->assertSessionHasNoErrors();

        $assessment = Assessment::firstOrFail();
        $this->assertSame([$module->course_id, $module->id, 70], [$assessment->course_id, $assessment->module_id, $assessment->passing_score]);
    }

    public function test_children_can_be_reordered_only_as_a_whole(): void
    {
        $this->signIn();
        $course = $this->course();
        [$a, $b] = [$this->lesson($course), $this->lesson($course)];
        $url = "/admin/content/modules/{$course->modules()->firstOrFail()->public_id}/order";

        $this->put($url, ['ids' => [$b->public_id]])->assertSessionHasErrors('ids');
        $this->put($url, ['ids' => [$b->public_id, $a->public_id]])->assertSessionHasNoErrors();
        $this->assertSame([1, 0], [$a->refresh()->sort_order, $b->refresh()->sort_order]);
    }

    public function test_two_admins_cannot_silently_overwrite_each_other(): void
    {
        $this->signIn();
        $course = $this->course();
        $version = $course->updated_at?->toIso8601String();
        $this->travel(5)->seconds();
        $this->put("/admin/content/courses/{$course->public_id}", [...self::COURSE, 'version' => $version, 'title' => 'Satu', 'status' => 'published'])
            ->assertSessionHasErrors('status');
        $course->update(['status' => 'draft']);
        $version = $course->refresh()->updated_at?->toIso8601String();
        $this->travel(5)->seconds();

        $this->put("/admin/content/courses/{$course->public_id}", [...self::COURSE, 'version' => $version, 'title' => 'Satu'])->assertSessionHasNoErrors();
        $this->put("/admin/content/courses/{$course->public_id}", [...self::COURSE, 'version' => $version, 'title' => 'Dua'])->assertSessionHasErrors('version');
        $this->assertSame('Satu', $course->refresh()->title);
    }

    public function test_a_deleted_word_returns_with_its_learning_history(): void
    {
        $this->signIn();
        $word = $this->word('Haus');
        $state = UserVocabulary::create(['user_id' => $this->student()->id, 'vocabulary_id' => $word->id, 'box' => 3]);
        $data = ['german' => 'Haus', 'part_of_speech' => 'noun', 'article' => 'das', 'translation_id' => $word->translation_id, 'level' => 'A1'];

        $this->post('/admin/content/vocabularies', $data)->assertSessionHasErrors('german');
        $this->delete("/admin/content/vocabularies/{$word->public_id}")->assertSessionHasNoErrors();
        $this->post('/admin/content/vocabularies', $data)->assertSessionHasNoErrors();

        $this->assertSame(['das', $word->id], [Vocabulary::firstOrFail()->article, Vocabulary::firstOrFail()->id]);
        $this->assertModelExists($state);
    }

    public function test_levels_can_be_added_and_hidden_but_not_deleted(): void
    {
        $this->signIn();
        $data = ['code' => 'A0', 'name' => 'Pemula', 'focus' => 'Pengenalan', 'sort_order' => 0, 'is_active' => true];
        $this->post('/admin/content/cefr-levels', $data)->assertSessionHasNoErrors();
        $this->post('/admin/content/cefr-levels', $data)->assertSessionHasErrors('code');
        $this->save('cefr-levels', $this->level('A0'), [...$data, 'is_active' => false])->assertSessionHasNoErrors();

        $this->assertFalse($this->level('A0')->is_active);
        $this->delete('/admin/content/cefr-levels/A0')->assertNotFound();
    }

    public function test_achievements_can_be_added_and_stopped(): void
    {
        $this->signIn();
        $data = ['name' => 'Sepuluh Latihan', 'description' => 'Selesaikan sepuluh latihan.', 'icon' => 'pencil', 'metric' => 'exercises_completed', 'xp_reward' => 30, 'is_active' => true, 'sort_order' => 9];
        $this->post('/admin/content/achievements', $data)->assertSessionHasErrors('target');
        $this->post('/admin/content/achievements', [...$data, 'metric' => 'level_completed', 'target' => 3])->assertSessionHasErrors('level');
        $this->post('/admin/content/achievements', [...$data, 'target' => 10, 'level' => 'A2'])->assertSessionHasNoErrors();

        $achievement = Achievement::where('name', 'Sepuluh Latihan')->sole();
        $this->assertSame([10, null, null], [$achievement->target, $achievement->level, $achievement->code]);
        $this->get('/admin/content/achievements')->assertInertia(fn (AssertableInertia $page) => $page->has('rows.data', 9));
        $this->delete("/admin/content/achievements/{$achievement->public_id}")->assertNotFound();
    }

    public function test_students_of_the_level_hear_about_a_new_course_once(): void
    {
        Event::fake([NewCourseAvailable::class]);
        $students = [];

        foreach (['A1' => 1, 'A2' => 1, 'none' => 1, 'gone' => 90] as $level => $days) {
            $students[$level] = User::factory()->withRole(RoleCode::Student)->create(['last_active_at' => now()->subDays($days)]);
            $students[$level]->profile()->create(['current_cefr_level_id' => CefrLevel::where('code', $level === 'gone' ? 'A1' : $level)->value('id')]);
        }

        $this->signIn();
        $course = $this->course(['status' => 'draft']);
        $this->lesson($course);
        $url = "/admin/content/courses/{$course->public_id}/status";
        Queue::fake();
        $this->put($url, ['status' => 'published'])->assertSessionHasNoErrors();
        $this->put($url, ['status' => 'archived']);
        $this->put($url, ['status' => 'published']);
        Queue::assertPushed(AnnounceCourse::class, 1);
        $job = Queue::pushed(AnnounceCourse::class)->sole();
        $this->assertGreaterThan(now()->addMinutes(9), $job->delay);

        $told = fn () => Event::dispatched(NewCourseAvailable::class)->map(fn (array $args) => $args[0]->userId)->all();
        $this->put($url, ['status' => 'archived']);
        app()->call([$job, 'handle']);
        $this->assertSame([], $told());
        $this->put($url, ['status' => 'published']);
        app()->call([$job, 'handle']);
        $this->assertSame([$students['A1']->id, $students['none']->id], $told());
    }

    public function test_every_change_is_audited(): void
    {
        $admin = $this->signIn();
        $course = $this->course(['status' => 'draft']);
        $this->save('courses', $course, [...self::COURSE, 'title' => 'Judul baru'])->assertSessionHasNoErrors();

        $log = AuditLog::where('action', 'content.updated')->firstOrFail();
        $this->assertSame([$admin->id, 'Kursus', 'Judul baru'], [$log->actor_id, $log->before['title'] ?? null, $log->after['title'] ?? null]);
    }

    public function test_an_editor_without_publish_rights_cannot_touch_live_content(): void
    {
        app(SyncRolesAndPermissions::class)->handle();
        $role = Role::where('code', RoleCode::ContentAdmin->value)->firstOrFail();
        $role->permissions()->sync(Permission::whereIn('code', ['admin.access', 'content.view', 'content.manage'])->pluck('id'));
        $this->signIn();
        $course = $this->course();
        $this->lesson($course);

        $this->save('courses', $course, self::COURSE)->assertForbidden();
        $this->put("/admin/content/courses/{$course->public_id}/status", ['status' => 'draft'])->assertForbidden();
        $this->post('/admin/content/cefr-levels', [])->assertForbidden();
        $course->update(['status' => 'draft']);
        $this->save('courses', $course, self::COURSE)->assertSessionHasNoErrors();
    }

    public function test_other_roles_cannot_reach_content(): void
    {
        $course = $this->course();
        $exercise = $this->exercise();

        foreach ([RoleCode::Student, RoleCode::SupportAdmin, RoleCode::FinanceAdmin] as $role) {
            $this->signIn($role);
            $this->get('/admin/content/courses')->assertForbidden();
            $this->get("/admin/content/exercises/{$exercise->public_id}/edit")->assertForbidden();
            $this->post('/admin/content/courses', self::COURSE)->assertForbidden();
            $this->put("/admin/content/courses/{$course->public_id}/status", ['status' => 'draft'])->assertForbidden();
            $this->delete("/admin/content/courses/{$course->public_id}")->assertForbidden();
            $this->post('/admin/media')->assertForbidden();
            $this->get('/admin/answers')->assertForbidden();
        }
    }

    public function test_every_list_and_form_opens(): void
    {
        $this->signIn();
        $lesson = $this->lesson();

        foreach (['cefr-levels', 'courses', 'exercises', 'vocabularies', 'vocabulary-categories', 'grammar-topics', 'assessments', 'achievements'] as $type) {
            $this->get("/admin/content/$type?search=a&level=A1&status=draft")->assertOk();
            $this->get("/admin/content/$type/create")->assertOk();
        }

        $this->get("/admin/content/exercises/create?parent={$lesson->public_id}")->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('trail', 3)->etc());
        $this->get('/admin/content/lessons')->assertNotFound();
        $this->get('/admin/content/lessons/create')->assertNotFound();
        $this->get('/admin/content/unknown')->assertNotFound();
        $this->get('/admin/content/words?search=a')->assertOk();
        $this->get('/admin/answers')->assertOk();
    }

    public function test_uploads_are_checked_by_content_and_stored_privately(): void
    {
        Storage::fake('local');
        $this->signIn();

        // File palsu Laravel menebak jenis dari nama, jadi yang ini memakai file sungguhan.
        $path = (string) tempnam(sys_get_temp_dir(), 'media');
        file_put_contents($path, '<?php echo 1;');
        $fake = new UploadedFile($path, 'foto.jpg', 'image/jpeg', null, true);
        $this->postJson('/admin/media', ['file' => $fake, 'alt_text' => 'x'])->assertUnprocessable();

        $image = UploadedFile::fake()->image('../../foto.php.png', 10, 10);
        $first = $this->postJson('/admin/media', ['file' => $image, 'alt_text' => 'Rumah'])->assertCreated()->json('data');
        $second = $this->postJson('/admin/media', ['file' => $image, 'alt_text' => 'Rumah lagi'])->assertCreated()->json('data');

        $file = MediaFile::firstOrFail();
        $this->assertSame([$first['id'], 1], [$second['id'], MediaFile::count()]);
        $this->assertMatchesRegularExpression('~^media/\d{4}/\d{2}/[0-9A-Z]{26}\.png$~i', $file->path);
        Storage::disk('local')->assertExists($file->path);
        $this->getJson('/admin/media?kind=image/')->assertJsonCount(1, 'data');
        $this->getJson('/admin/media?kind=audio/')->assertJsonCount(0, 'data');

        $this->post('/admin/content/courses', [...self::COURSE, 'thumbnail' => $file->public_id])->assertSessionHasNoErrors();
        $this->assertSame($file->id, Course::firstOrFail()->thumbnail_media_id);
    }

    public function test_reviewed_answers_can_teach_the_answer_list(): void
    {
        $student = $this->student();
        $exercise = $this->exercise();
        $this->question($exercise, QuestionType::ShortAnswer, ['accepted' => ['Berlin']]);
        $this->actingAs($student, 'sanctum');
        $attempt = $this->postJson("/api/v1/exercises/{$exercise->public_id}/start")->json('data');
        $this->postJson("/api/v1/exercise-attempts/{$attempt['id']}/submit", ['answers' => [$attempt['questions'][0]['id'] => ['text' => 'In Berlin']]])->assertOk();

        $this->app?->make('auth')->shouldUse('web');
        $this->signIn();
        $id = 0;
        $this->get('/admin/answers')->assertInertia(function (AssertableInertia $page) use (&$id): void {
            $page->has('answers.data', 1)->where('answers.data.0.answer', 'In Berlin')->etc();
            $id = $page->toArray()['props']['answers']['data'][0]['id'];
        });
        $this->put("/admin/answers/$id", ['is_correct' => true, 'remember' => true])->assertSessionHasNoErrors();

        $this->assertSame(['Berlin', 'In Berlin'], $exercise->questions()->firstOrFail()->answer_key['accepted']);
        $this->get('/admin/answers')->assertInertia(fn (AssertableInertia $page) => $page->has('answers.data', 0)->etc());
    }
}
