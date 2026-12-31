<?php

namespace Tests\Unit;

use App\Modules\Assessment\Enums\QuestionType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GradingTest extends TestCase
{
    /** @return iterable<string, array{string, ?bool, list<string>}> */
    public static function textAnswers(): iterable
    {
        yield 'persis' => ['Mädchen', true, []];
        yield 'spasi dan tanda baca akhir' => ['  Mädchen . ', true, []];
        yield 'ejaan pengganti' => ['Maedchen', true, ['umlaut']];
        yield 'huruf kecil' => ['mädchen', true, ['capitalization']];
        yield 'dua catatan' => ['maedchen', true, ['capitalization', 'umlaut']];
        yield 'umlaut hilang' => ['Madchen', false, []];
        yield 'kosong' => ['   ', false, []];
    }

    /** @param list<string> $notes */
    #[DataProvider('textAnswers')]
    public function test_text_answers(string $answer, ?bool $correct, array $notes): void
    {
        $grade = QuestionType::FillBlank->grader()->grade(['accepted' => ['Junge', 'Mädchen']], ['text' => $answer]);

        $this->assertSame([$correct, $notes], [$grade->isCorrect, $grade->notes]);
    }

    public function test_schon_and_schoen_are_different_words(): void
    {
        $grader = QuestionType::FillBlank->grader();

        $this->assertFalse($grader->grade(['accepted' => ['schön']], ['text' => 'schon'])->isCorrect);
        $this->assertTrue($grader->grade(['accepted' => ['schön']], ['text' => 'schoen'])->isCorrect);
    }

    public function test_capital_letters_count_when_the_question_is_about_them(): void
    {
        $grade = QuestionType::FillBlank->grader()->grade(['accepted' => ['Hund'], 'case_sensitive' => true], ['text' => 'hund']);

        $this->assertFalse($grade->isCorrect);
    }

    public function test_open_answers_outside_the_list_wait_for_a_person(): void
    {
        $grader = QuestionType::Translation->grader();
        $key = ['accepted' => ['Ich heiße Anna']];

        $this->assertTrue($grader->grade($key, ['text' => 'Ich heiße Anna.'])->isCorrect);
        $this->assertNull($grader->grade($key, ['text' => 'Mein Name ist Anna'])->isCorrect);
        $this->assertFalse($grader->grade($key, [])->isCorrect);
    }

    public function test_matching_gives_partial_credit(): void
    {
        $grader = QuestionType::Matching->grader();
        $key = ['pairs' => ['a' => '1', 'b' => '2']];

        $this->assertTrue($grader->grade($key, ['pairs' => ['a' => '1', 'b' => '2']])->isCorrect);
        $half = $grader->grade($key, ['pairs' => ['a' => '1', 'b' => '1']]);
        $this->assertSame([false, 0.5], [$half->isCorrect, $half->ratio]);
    }

    public function test_arrangement_accepts_every_valid_order_and_uses_each_word_once(): void
    {
        $grader = QuestionType::SentenceArrangement->grader();
        $key = ['accepted' => ['Heute gehe ich.', 'Ich gehe heute.'], 'tokens' => ['x' => 'Heute', 'y' => 'gehe', 'z' => 'ich']];

        $this->assertTrue($grader->grade($key, ['tokens' => ['x', 'y', 'z']])->isCorrect);
        $this->assertTrue($grader->grade($key, ['tokens' => ['z', 'y', 'x']])->isCorrect);
        $this->assertFalse($grader->grade($key, ['tokens' => ['y', 'x', 'z']])->isCorrect);
        $this->assertFalse($grader->grade($key, ['tokens' => ['x', 'y', 'z', 'z']])->isCorrect);
    }

    public function test_malformed_answers_are_wrong_not_errors(): void
    {
        $this->assertFalse(QuestionType::MultipleChoice->grader()->grade(['correct' => 'a'], ['option' => ['a']])->isCorrect);
        $this->assertFalse(QuestionType::TrueFalse->grader()->grade(['correct' => false], [])->isCorrect);
        $this->assertFalse(QuestionType::Matching->grader()->grade(['pairs' => ['a' => '1']], ['pairs' => 'a'])->isCorrect);
        $this->assertFalse(QuestionType::FillBlank->grader()->grade(['accepted' => ['a']], ['text' => ['a']])->isCorrect);
    }
}
