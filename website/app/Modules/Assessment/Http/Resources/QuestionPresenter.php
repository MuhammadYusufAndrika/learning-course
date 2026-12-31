<?php

namespace App\Modules\Assessment\Http\Resources;

use App\Models\MediaFile;
use App\Modules\Assessment\Models\AssessmentAnswer;
use App\Modules\Assessment\Models\ExerciseAnswer;
use App\Modules\Assessment\Support\QuestionSnapshot;

/**
 * Satu-satunya tempat soal dikirim ke klien. Kunci jawaban hanya ikut setelah attempt diserahkan.
 *
 * @phpstan-import-type Snapshot from QuestionSnapshot
 */
class QuestionPresenter
{
    /**
     * @param  list<Snapshot>  $questions
     * @param  array<int, ExerciseAnswer|AssessmentAnswer>  $answers  menurut id soal
     * @return list<array<string, mixed>>
     */
    public static function all(array $questions, array $answers, bool $reveal): array
    {
        $media = MediaFile::whereKey(array_filter(array_column($questions, 'media_id')))->get()->keyBy('id');

        return array_map(function (array $question) use ($answers, $reveal, $media): array {
            $answer = $answers[$question['question_id']] ?? null;

            return [
                'id' => $question['id'],
                'type' => $question['type'],
                'prompt' => $question['prompt'],
                'media' => ($media[$question['media_id']] ?? null)?->toSummary(),
                'options' => $question['options'],
                'matches' => $question['matches'],
                'answer' => (object) ($answer->answer ?? []),
                'result' => ! $reveal || $answer === null ? null : [
                    'is_correct' => $answer->is_correct,
                    'score' => $answer->score === null ? null : (float) $answer->score,
                    'max_score' => $question['weight'],
                    'checked_by_ai' => $answer instanceof ExerciseAnswer && $answer->graded_by === 'ai',
                    'notes' => array_map(self::note(...), $answer->feedback ?? []),
                    'solution' => QuestionSnapshot::solution($question),
                    'explanation' => $question['explanation'],
                ],
            ];
        }, $questions);
    }

    private static function note(string $code): string
    {
        return match ($code) {
            'umlaut' => __('Correct. The spelling with ä, ö, ü or ß is better.'),
            'capitalization' => __('Check upper and lower case. In German, every noun starts with a capital letter.'),
            'partial' => __('Some pairs are correct.'),
            'pending' => __('Your answer is not in our list, so it will be checked. It does not lower your score until then.'),
            default => $code,
        };
    }
}
