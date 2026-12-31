<?php

namespace App\Modules\Administration\Content;

use App\Models\MediaFile;
use App\Modules\Assessment\Enums\QuestionType;
use App\Modules\Assessment\Grading\TextGrader;
use App\Modules\Assessment\Support\Question;
use App\Modules\Learning\Models\CefrLevel;

/** Bagian form soal yang sama untuk exercise dan assessment. */
final class QuestionForm
{
    private const array TEXT = [QuestionType::FillBlank, QuestionType::SentenceArrangement, QuestionType::Translation, QuestionType::ShortAnswer];

    /** @param list<QuestionType> $types */
    public static function field(array $types, bool $withLevel = false): Field
    {
        return Field::repeater('questions', 'Questions', [
            Field::id(),
            Field::select('type', 'Question type', $types)->required()->default($types[0]),
            ...($withLevel ? [Field::select('level', 'Level', self::levels())] : []),
            Field::textarea('prompt', 'Question', 2000)->required(),
            Field::media('media', 'Image or audio', ''),
            Field::repeater('options', 'Choices', [
                Field::text('label', 'Choice', 500)->required(),
                Field::checkbox('is_correct', 'Correct answer'),
            ], min: 2, max: 8)->required()->when('type', QuestionType::MultipleChoice),
            Field::repeater('pairs', 'Pairs', [
                Field::text('label', 'Left', 500)->required(),
                Field::text('match_key', 'Right', 500)->required(),
            ], min: 2, max: 12)->required()->when('type', QuestionType::Matching),
            Field::checkbox('is_true', 'The statement is true')->when('type', QuestionType::TrueFalse),
            Field::lines('accepted', 'Accepted answers')->required()->when('type', ...self::TEXT)
                ->help('One answer per line. The first one is shown as the solution. For sentence arrangement, every line must use the same words.'),
            Field::checkbox('case_sensitive', 'Capital letters must match')->when('type', QuestionType::FillBlank),
            Field::textarea('explanation', 'Explanation', 2000)->help('Shown after the answers are submitted.'),
            Field::number('weight', 'Points', 1, 20)->required()->default(1),
        ], max: 200);
    }

    /** @return array<string, mixed> */
    public static function values(Question $question): array
    {
        $options = $question->optionList();

        return [
            'id' => $question->public_id,
            'type' => $question->type->value,
            'level' => $question->levelId() === null ? '' : (CefrLevel::find($question->levelId())->code ?? ''),
            'prompt' => $question->prompt,
            'media' => $question->media_id === null ? null : MediaFile::whereKey($question->media_id)->value('public_id'),
            'options' => $question->type === QuestionType::MultipleChoice
                ? array_map(fn (array $option) => ['label' => $option['label'], 'is_correct' => $option['is_correct']], $options) : [],
            'pairs' => $question->type === QuestionType::Matching
                ? array_map(fn (array $option) => ['label' => $option['label'], 'match_key' => $option['match_key']], $options) : [],
            'is_true' => $question->answer_key['correct'] ?? false,
            'accepted' => $question->answer_key['accepted'] ?? [],
            'case_sensitive' => $question->answer_key['case_sensitive'] ?? false,
            'explanation' => $question->explanation ?? '',
            'weight' => $question->weight,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{type: string, prompt: string, media_id: int|null, answer_key: array<string, mixed>, explanation: string|null, weight: int}
     */
    public static function attributes(array $data): array
    {
        $type = QuestionType::from($data['type']);

        return [
            'type' => $type->value,
            'prompt' => $data['prompt'],
            'media_id' => $data['media'] === null ? null : MediaFile::where('public_id', $data['media'])->value('id'),
            'answer_key' => match (true) {
                $type === QuestionType::TrueFalse => ['correct' => $data['is_true']],
                $type === QuestionType::FillBlank => ['accepted' => $data['accepted'], 'case_sensitive' => $data['case_sensitive']],
                in_array($type, self::TEXT, true) => ['accepted' => $data['accepted']],
                default => [],
            },
            'explanation' => $data['explanation'],
            'weight' => $data['weight'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{label: string, is_correct: bool, match_key: string|null}>
     */
    public static function options(array $data): array
    {
        /** @var list<array{label: string, is_correct?: bool, match_key?: string}> $rows */
        $rows = $data['type'] === QuestionType::Matching->value ? $data['pairs'] : $data['options'];

        return array_map(fn (array $row) => [
            'label' => $row['label'],
            'is_correct' => $row['is_correct'] ?? false,
            'match_key' => $row['match_key'] ?? null,
        ], $rows);
    }

    /**
     * Kesalahan yang membuat soal tidak bisa dijawab dengan benar.
     *
     * @param  list<array<string, mixed>>  $questions
     * @return array<string, string>
     */
    public static function errors(array $questions): array
    {
        $errors = [];

        foreach ($questions as $i => $question) {
            $key = "questions.$i";

            switch (QuestionType::from($question['type'])) {
                case QuestionType::MultipleChoice:
                    if (count(array_filter(array_column($question['options'], 'is_correct'))) !== 1) {
                        $errors["$key.options"] = __('Mark exactly one choice as correct.');
                    } elseif (self::hasDuplicates(array_column($question['options'], 'label'))) {
                        $errors["$key.options"] = __('Two choices have the same text.');
                    }
                    break;
                case QuestionType::Matching:
                    // Sisi kanan yang sama membuat jawaban yang masuk akal dinilai salah.
                    if (self::hasDuplicates(array_column($question['pairs'], 'label')) || self::hasDuplicates(array_column($question['pairs'], 'match_key'))) {
                        $errors["$key.pairs"] = __('Every item may appear only once on each side.');
                    }
                    break;
                case QuestionType::SentenceArrangement:
                    $words = array_map(self::words(...), $question['accepted']);

                    if (count($words[0]) < 2) {
                        $errors["$key.accepted"] = __('The sentence needs at least two words.');
                    } elseif (count(array_unique($words, SORT_REGULAR)) > 1) {
                        $errors["$key.accepted"] = __('Every accepted order must use the same words.');
                    }
                    break;
                default:
                    break;
            }
        }

        return $errors;
    }

    /** @return list<array{value: string, label: string}> */
    public static function levels(): array
    {
        return array_values(CefrLevel::orderBy('sort_order')->get()
            ->map(fn (CefrLevel $level) => ['value' => $level->code, 'label' => "{$level->code} - {$level->name}"])->all());
    }

    /** @param list<string> $texts */
    private static function hasDuplicates(array $texts): bool
    {
        return count(array_unique(array_map(mb_strtolower(...), $texts))) !== count($texts);
    }

    /** @return list<string> */
    private static function words(string $sentence): array
    {
        $words = explode(' ', mb_strtolower(TextGrader::normalize($sentence)));
        sort($words);

        return $words;
    }
}
