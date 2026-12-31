<?php

namespace App\Modules\Conversation\Services;

use App\Modules\Conversation\Models\AiEvaluation;

/** Bentuk jawaban evaluasi, dan penyaringan sebelum ditampilkan ke siswa. */
final class EvaluationFormat
{
    /** @return array<string, mixed> */
    public static function schema(): array
    {
        $text = ['type' => 'string'];
        $list = fn (array $item): array => ['type' => 'array', 'items' => $item];
        $score = self::object(['score' => ['type' => 'integer'], 'note' => $text]);

        return self::object([
            'summary' => $text,
            'scores' => self::object(array_fill_keys(AiEvaluation::SKILLS, $score)),
            'mistakes' => $list(self::object(['quote' => $text, 'correction' => $text, 'explanation' => $text])),
            'vocabulary_items' => $list(self::object(['german' => $text, 'meaning' => $text])),
            'grammar_topics' => $list(self::object(['title' => $text, 'reason' => $text])),
            'suggestions' => $list($text),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  string  $spoken  semua ucapan siswa
     * @return array{array<string, int>, array<string, mixed>} skor, lalu penjelasannya
     */
    public static function clean(array $data, string $spoken): array
    {
        $scores = $notes = [];

        foreach (AiEvaluation::SKILLS as $skill) {
            $scores[$skill] = max(0, min(100, (int) ($data['scores'][$skill]['score'] ?? 0)));
            $notes[$skill] = self::text($data['scores'][$skill]['note'] ?? '');
        }

        // Kutipan yang tidak ada di transcript berarti karangan model, jadi dibuang.
        $haystack = self::normalize($spoken);
        $mistakes = array_filter(
            self::rows($data['mistakes'] ?? [], ['quote', 'correction', 'explanation'], 20),
            fn (array $row) => ($quote = self::normalize($row['quote'])) !== '' && str_contains($haystack, $quote),
        );

        return [$scores, [
            'summary' => self::text($data['summary'] ?? ''),
            'notes' => $notes,
            'mistakes' => array_slice(array_values($mistakes), 0, 8),
            'vocabulary_items' => self::rows($data['vocabulary_items'] ?? [], ['german', 'meaning'], 8),
            'grammar_topics' => self::rows($data['grammar_topics'] ?? [], ['title', 'reason'], 3),
            'suggestions' => array_slice(array_values(array_filter(array_map(self::text(...), (array) ($data['suggestions'] ?? [])))), 0, 3),
        ]];
    }

    /**
     * @param  list<string>  $keys
     * @return list<array<string, string>>
     */
    private static function rows(mixed $rows, array $keys, int $limit): array
    {
        $clean = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $item = [];

            foreach ($keys as $key) {
                $item[$key] = self::text($row[$key] ?? '');
            }

            if ($item[$keys[0]] !== '') {
                $clean[] = $item;
            }
        }

        return array_slice($clean, 0, $limit);
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, 1000) : '';
    }

    private static function normalize(string $text): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($text)));
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    private static function object(array $properties): array
    {
        return ['type' => 'object', 'properties' => $properties, 'required' => array_keys($properties), 'additionalProperties' => false];
    }
}
