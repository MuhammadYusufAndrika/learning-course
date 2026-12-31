<?php

namespace App\Modules\Assessment\Support;

use App\Modules\Assessment\Enums\QuestionType;
use App\Modules\Assessment\Grading\TextGrader;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Salinan soal saat attempt dimulai. Perubahan soal oleh admin tidak mengubah attempt yang sudah ada.
 * `key` dan `explanation` hanya boleh keluar dari server setelah attempt diserahkan.
 *
 * @phpstan-type Choice array{id: string, label: string}
 * @phpstan-type Snapshot array{
 *     question_id: int, id: string, type: string, prompt: string, media_id: int|null, weight: int,
 *     level_id: int|null, explanation: string|null, options: list<Choice>, matches: list<Choice>, key: array<string, mixed>
 * }
 */
class QuestionSnapshot
{
    /** @return Snapshot */
    public static function of(Question $question, bool $shuffle): array
    {
        $options = $question->optionList();
        $choices = array_map(fn (array $option) => Arr::only($option, ['id', 'label']), $options);
        $matches = [];
        $key = $question->answer_key;

        if ($question->type === QuestionType::MultipleChoice) {
            // Id tersimpan berurutan menurut susunan admin, jadi bisa membocorkan pilihan yang benar.
            $choices = array_map(fn (array $option) => ['id' => Str::random(8), 'label' => $option['label']], $options);
            $key = ['correct' => $choices[(int) array_search(true, array_column($options, 'is_correct'), true)]['id'] ?? null];
            $choices = $shuffle ? Arr::shuffle($choices) : $choices;
        } elseif ($question->type === QuestionType::Matching) {
            // Id sisi kanan dibuat baru supaya pasangannya tidak bisa ditebak dari id.
            $pairs = [];

            foreach ($options as $option) {
                $id = (string) Str::ulid();
                $pairs[$option['id']] = $id;
                $matches[] = ['id' => $id, 'label' => (string) $option['match_key']];
            }

            $key = ['pairs' => $pairs];
            $choices = Arr::shuffle($choices);
            usort($matches, fn (array $a, array $b) => strcasecmp($a['label'], $b['label']));
        } elseif ($question->type === QuestionType::SentenceArrangement) {
            /** @var list<string> $accepted */
            $accepted = $key['accepted'];
            $words = explode(' ', TextGrader::normalize($accepted[0]));
            $choices = array_map(fn (string $word) => ['id' => Str::random(8), 'label' => $word], $words);
            $key = ['accepted' => $accepted, 'tokens' => array_column($choices, 'label', 'id')];
            $choices = self::reorder($choices);
        }

        return [
            'question_id' => $question->id,
            'id' => $question->public_id,
            'type' => $question->type->value,
            'prompt' => $question->prompt,
            'media_id' => $question->media_id,
            'weight' => (int) $question->weight,
            'level_id' => $question->levelId(),
            'explanation' => $question->explanation,
            'options' => array_values($choices),
            'matches' => $matches,
            'key' => $key,
        ];
    }

    /**
     * Hanya mengambil bagian jawaban yang dikenal untuk jenis soalnya.
     *
     * @param  Snapshot  $question
     * @return array<string, mixed>
     */
    public static function cleanAnswer(array $question, mixed $answer): array
    {
        if (! is_array($answer)) {
            return [];
        }

        return match (QuestionType::from($question['type'])) {
            QuestionType::MultipleChoice => is_string($answer['option'] ?? null) ? ['option' => Str::limit($answer['option'], 26, '')] : [],
            QuestionType::TrueFalse => isset($answer['value']) ? ['value' => filter_var($answer['value'], FILTER_VALIDATE_BOOLEAN)] : [],
            QuestionType::Matching => ['pairs' => array_filter(
                array_intersect_key(is_array($answer['pairs'] ?? null) ? $answer['pairs'] : [], array_column($question['options'], 'label', 'id')),
                fn ($id) => in_array($id, array_column($question['matches'], 'id'), true),
            )],
            QuestionType::SentenceArrangement => ['tokens' => array_values(array_intersect(
                array_filter(is_array($answer['tokens'] ?? null) ? $answer['tokens'] : [], is_string(...)),
                array_column($question['options'], 'id'),
            ))],
            default => is_string($answer['text'] ?? null) ? ['text' => Str::limit($answer['text'], 500, '')] : [],
        };
    }

    /**
     * Jawaban yang benar dalam bentuk teks, untuk pembahasan.
     *
     * @param  Snapshot  $question
     * @return list<string>
     */
    public static function solution(array $question): array
    {
        $key = $question['key'];
        $labels = array_column($question['options'], 'label', 'id');

        return match (QuestionType::from($question['type'])) {
            QuestionType::MultipleChoice => isset($labels[$key['correct']]) ? [$labels[$key['correct']]] : [],
            QuestionType::TrueFalse => [$key['correct'] === true ? __('True') : __('False')],
            QuestionType::Matching => array_map(
                fn (array $option) => $option['label'].' – '.(array_column($question['matches'], 'label', 'id')[$key['pairs'][$option['id']]] ?? ''),
                $question['options'],
            ),
            default => array_values($key['accepted']),
        };
    }

    /**
     * Mengacak kata tanpa pernah menampilkan urutan yang sudah benar.
     *
     * @param  list<Choice>  $choices
     * @return list<Choice>
     */
    private static function reorder(array $choices): array
    {
        $labels = array_column($choices, 'label');

        if (count(array_unique($labels)) < 2) {
            return $choices;
        }

        do {
            $shuffled = array_values(Arr::shuffle($choices));
        } while (array_column($shuffled, 'label') === $labels);

        return $shuffled;
    }
}
