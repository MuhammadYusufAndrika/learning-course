<?php

namespace App\Modules\Assessment\Grading;

class ArrangementGrader implements QuestionGrader
{
    public function grade(array $key, array $answer): Grade
    {
        /** @var array<string, string> $tokens */
        $tokens = $key['tokens'];
        /** @var list<string> $accepted */
        $accepted = $key['accepted'];
        $given = array_filter(is_array($answer['tokens'] ?? null) ? $answer['tokens'] : [], is_string(...));

        // Setiap kata hanya boleh dipakai sekali.
        if (count($given) !== count(array_unique($given))) {
            return Grade::wrong();
        }

        // Kata awal kalimat berubah jika urutannya berbeda, jadi huruf kapital tidak dibandingkan.
        $sentence = mb_strtolower(implode(' ', array_map(fn (string $id) => $tokens[$id] ?? '', $given)));
        $accepted = array_map(fn (string $text) => mb_strtolower(TextGrader::normalize($text)), $accepted);

        return in_array($sentence, $accepted, true) ? Grade::correct() : Grade::wrong();
    }
}
