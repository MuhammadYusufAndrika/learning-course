<?php

namespace App\Modules\Assessment\Enums;

use App\Modules\Assessment\Grading\ArrangementGrader;
use App\Modules\Assessment\Grading\ChoiceGrader;
use App\Modules\Assessment\Grading\MatchingGrader;
use App\Modules\Assessment\Grading\OpenTextGrader;
use App\Modules\Assessment\Grading\QuestionGrader;
use App\Modules\Assessment\Grading\TextGrader;
use App\Modules\Assessment\Grading\TrueFalseGrader;

enum QuestionType: string
{
    case MultipleChoice = 'multiple_choice';
    case TrueFalse = 'true_false';
    case FillBlank = 'fill_blank';
    case Matching = 'matching';
    case SentenceArrangement = 'sentence_arrangement';
    case Translation = 'translation';
    case ShortAnswer = 'short_answer';

    public function grader(): QuestionGrader
    {
        return match ($this) {
            self::MultipleChoice => new ChoiceGrader,
            self::TrueFalse => new TrueFalseGrader,
            self::FillBlank => new TextGrader,
            self::Matching => new MatchingGrader,
            self::SentenceArrangement => new ArrangementGrader,
            self::Translation, self::ShortAnswer => new OpenTextGrader,
        };
    }

    /** Soal terbuka bisa punya jawaban benar di luar daftar, jadi tidak dipakai di assessment. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Translation, self::ShortAnswer], true);
    }

    /** @return list<self> */
    public static function closed(): array
    {
        return array_values(array_filter(self::cases(), fn (self $type) => ! $type->isOpen()));
    }
}
