<?php

namespace App\Modules\Assessment\Grading;

class MatchingGrader implements QuestionGrader
{
    /** Nilai sebagian untuk setiap pasangan yang benar. */
    public function grade(array $key, array $answer): Grade
    {
        /** @var array<string, string> $pairs */
        $pairs = $key['pairs'];
        $given = is_array($answer['pairs'] ?? null) ? $answer['pairs'] : [];
        $correct = count(array_filter($pairs, fn (string $right, string $left) => ($given[$left] ?? null) === $right, ARRAY_FILTER_USE_BOTH));

        return match ($correct) {
            count($pairs) => Grade::correct(),
            0 => Grade::wrong(),
            default => new Grade(false, $correct / count($pairs), ['partial']),
        };
    }
}
