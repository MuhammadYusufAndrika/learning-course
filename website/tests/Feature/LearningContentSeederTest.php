<?php

namespace Tests\Feature;

use App\Modules\Assessment\Enums\AssessmentType;
use App\Modules\Assessment\Enums\QuestionType;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\Exercise;
use App\Modules\Assessment\Support\Question;
use App\Modules\Assessment\Support\QuestionSnapshot;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\Vocabulary;
use Database\Seeders\LearningContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LearningContentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_course_is_complete_correct_and_safe_to_seed_again(): void
    {
        $this->seed(LearningContentSeeder::class);
        $words = Vocabulary::count();
        $course = Course::firstOrFail();
        $course->update(['description' => 'Diubah admin']);

        $this->seed(LearningContentSeeder::class);

        $this->assertSame(1, Course::count());
        $this->assertSame('Diubah admin', $course->refresh()->description);
        $this->assertSame($words, Vocabulary::count());
        $this->assertSame(24, Lesson::where('status', 'published')->count());
        $this->assertSame(0, Lesson::whereDoesntHave('contents')->count());
        $this->assertSame(8, Assessment::where('status', 'published')->count());
        $this->assertSame(42, Assessment::where('type', AssessmentType::Placement)->firstOrFail()->questions()->count());
        $this->assertAnswerKeysAreRight();
    }

    public function test_production_receives_drafts(): void
    {
        $this->app?->detectEnvironment(fn () => 'production');

        app(LearningContentSeeder::class)->run();

        $this->assertSame('draft', Course::firstOrFail()->status->value);
        $this->assertSame(0, Assessment::where('status', 'published')->count());
    }

    /** Kunci jawaban setiap soal harus dinilai benar oleh penilai yang dipakai siswa. */
    private function assertAnswerKeysAreRight(): void
    {
        $questions = [
            ...Exercise::with('questions.options')->get()->flatMap->questions,
            ...Assessment::with('questions')->get()->flatMap->questions,
        ];
        $this->assertGreaterThan(250, count($questions));

        foreach ($questions as $question) {
            $this->assertInstanceOf(Question::class, $question);
            $snapshot = QuestionSnapshot::of($question, true);

            foreach ($this->rightAnswers($snapshot) as $answer) {
                $grade = $question->type->grader()->grade($snapshot['key'], QuestionSnapshot::cleanAnswer($snapshot, $answer));
                $this->assertTrue($grade->isCorrect, "Kunci dinilai salah: {$question->prompt} ".json_encode($snapshot['key']));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return list<array<string, mixed>>
     */
    private function rightAnswers(array $snapshot): array
    {
        $key = $snapshot['key'];

        return match (QuestionType::from($snapshot['type'])) {
            QuestionType::MultipleChoice => [['option' => $key['correct']]],
            QuestionType::TrueFalse => [['value' => $key['correct']]],
            QuestionType::Matching => [['pairs' => $key['pairs']]],
            QuestionType::SentenceArrangement => array_map(fn (string $sentence) => ['tokens' => $this->tokens($sentence, $key['tokens'])], $key['accepted']),
            default => array_map(fn (string $text) => ['text' => $text], $key['accepted']),
        };
    }

    /**
     * @param  array<string, string>  $tokens
     * @return list<string>
     */
    private function tokens(string $sentence, array $tokens): array
    {
        $tokens = array_map(Str::lower(...), $tokens);

        return array_map(function (string $word) use (&$tokens): string {
            $id = (string) array_search(Str::lower($word), $tokens, true);
            unset($tokens[$id]);

            return $id;
        }, explode(' ', $sentence));
    }
}
