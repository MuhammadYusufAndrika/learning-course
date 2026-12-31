<?php

namespace App\Modules\Assessment\Grading;

/** Jawaban di luar daftar belum tentu salah, jadi menunggu penilaian dan tidak mengurangi nilai. */
class OpenTextGrader extends TextGrader
{
    public function grade(array $key, array $answer): Grade
    {
        $grade = parent::grade($key, $answer);
        $isEmpty = self::normalize(is_string($answer['text'] ?? null) ? $answer['text'] : '') === '';

        return $grade->isCorrect === true || $isEmpty ? $grade : Grade::pending();
    }
}
