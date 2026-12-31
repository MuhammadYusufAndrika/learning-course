<?php

namespace App\Modules\Assessment\Enums;

/** Sepuluh jenis latihan di PRD 4.8. Tiga yang terakhir boleh mencampur jenis soal. */
enum ExerciseType: string
{
    case MultipleChoice = 'multiple_choice';
    case FillBlank = 'fill_blank';
    case Matching = 'matching';
    case SentenceArrangement = 'sentence_arrangement';
    case Translation = 'translation';
    case TrueFalse = 'true_false';
    case ShortAnswer = 'short_answer';
    case Listening = 'listening';
    case VocabularyQuiz = 'vocabulary_quiz';
    case GrammarQuiz = 'grammar_quiz';

    /** @return list<QuestionType> */
    public function questionTypes(): array
    {
        $only = QuestionType::tryFrom($this->value);

        return $only === null ? QuestionType::cases() : [$only];
    }
}
