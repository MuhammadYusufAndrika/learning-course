<?php

namespace Tests\Support;

use App\Models\User;
use App\Modules\Assessment\Enums\QuestionType;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentQuestion;
use App\Modules\Assessment\Models\Exercise;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Learning\Models\CefrLevel;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\Module;
use App\Modules\Learning\Models\Vocabulary;
use Illuminate\Support\Str;

trait BuildsCourses
{
    protected function student(): User
    {
        return User::factory()->withRole(RoleCode::Student)->create();
    }

    protected function level(string $code = 'A1'): CefrLevel
    {
        return CefrLevel::where('code', $code)->firstOrFail();
    }

    /** @param array<string, mixed> $attributes */
    protected function course(array $attributes = []): Course
    {
        return Course::create(['cefr_level_id' => $this->level()->id, 'title' => 'Kursus', 'status' => 'published', ...$attributes]);
    }

    /** @param array<string, mixed> $attributes */
    protected function lesson(?Course $course = null, array $attributes = []): Lesson
    {
        $course ??= $this->course();
        $module = $course->modules()->first() ?? Module::create(['course_id' => $course->id, 'title' => 'Modul', 'status' => 'published']);

        return Lesson::create([
            'module_id' => $module->id, 'title' => 'Pelajaran', 'status' => 'published',
            'sort_order' => Lesson::where('module_id', $module->id)->count(), ...$attributes,
        ]);
    }

    protected function word(string $german, ?Lesson $lesson = null): Vocabulary
    {
        $word = Vocabulary::create([
            'cefr_level_id' => $this->level()->id, 'german' => $german,
            'part_of_speech' => 'noun', 'translation_id' => "arti $german",
        ]);
        $lesson?->vocabularies()->attach($word);

        return $word;
    }

    /** @param array<string, mixed> $attributes */
    protected function exercise(?Lesson $lesson = null, array $attributes = []): Exercise
    {
        return Exercise::create([
            'lesson_id' => $lesson?->id, 'title' => 'Latihan', 'type' => 'grammar_quiz',
            'status' => 'published', 'shuffle_questions' => false, ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $key
     * @param  list<array{0: string, 1?: bool, 2?: string}>  $options  label, benar, pasangan
     */
    protected function question(Exercise $exercise, QuestionType $type, array $key = [], array $options = [], int $weight = 1): void
    {
        $question = $exercise->questions()->create([
            'type' => $type, 'prompt' => 'Soal', 'answer_key' => $key, 'explanation' => 'RAHASIA-pembahasan',
            'weight' => $weight, 'sort_order' => $exercise->questions()->count(),
        ]);

        foreach ($options as $option) {
            $question->options()->create(['label' => $option[0], 'is_correct' => $option[1] ?? false, 'match_key' => $option[2] ?? null]);
        }
    }

    /** @param array<string, mixed> $attributes */
    protected function assessment(array $attributes = []): Assessment
    {
        return Assessment::create([
            'type' => 'level', 'title' => 'Tes', 'time_limit_seconds' => 600, 'passing_score' => 60,
            'questions_per_attempt' => 2, 'status' => 'published', ...$attributes,
        ]);
    }

    /** Soal benar atau salah yang jawabannya selalu "benar". */
    protected function bank(Assessment $assessment, int $count, ?CefrLevel $level = null): void
    {
        for ($i = 0; $i < $count; $i++) {
            AssessmentQuestion::create([
                'assessment_id' => $assessment->id, 'cefr_level_id' => $level?->id, 'type' => 'true_false',
                'prompt' => ($level->code ?? '').Str::random(5), 'options' => [], 'answer_key' => ['correct' => true],
            ]);
        }
    }
}
