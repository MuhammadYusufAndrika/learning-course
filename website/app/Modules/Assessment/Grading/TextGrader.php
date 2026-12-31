<?php

namespace App\Modules\Assessment\Grading;

/** Mencocokkan jawaban teks. Ejaan pengganti umlaut dan huruf kapital hanya menjadi catatan. */
class TextGrader implements QuestionGrader
{
    public function grade(array $key, array $answer): Grade
    {
        $given = self::normalize(is_string($answer['text'] ?? null) ? $answer['text'] : '');

        if ($given === '') {
            return Grade::wrong();
        }

        /** @var list<string> $accepted */
        $accepted = $key['accepted'];
        $caseSensitive = (bool) ($key['case_sensitive'] ?? false);
        $best = null;

        foreach (array_map(self::normalize(...), $accepted) as $expected) {
            $sameLetters = mb_strtolower(self::fold($given)) === mb_strtolower(self::fold($expected));
            $sameCase = self::fold($given) === self::fold($expected);

            if (! $sameLetters || ($caseSensitive && ! $sameCase)) {
                continue;
            }

            $notes = array_values(array_filter([
                $sameCase ? null : 'capitalization',
                mb_strtolower($given) === mb_strtolower($expected) ? null : 'umlaut',
            ]));

            if ($best === null || count($notes) < count($best)) {
                $best = $notes;
            }
        }

        return $best === null ? Grade::wrong() : Grade::correct($best);
    }

    public static function normalize(string $text): string
    {
        $text = strtr($text, ['’' => "'", '‘' => "'", '„' => '"', '“' => '"', '”' => '"', "\u{00A0}" => ' ']);
        $text = class_exists(\Normalizer::class) ? (\Normalizer::normalize($text) ?: $text) : $text;

        return trim((string) preg_replace(['/\s+/u', '/[\s.!?,;:]+$/u'], [' ', ''], trim($text)));
    }

    /** Menyamakan umlaut dengan ejaan penggantinya: ä dan ae, ß dan ss. */
    private static function fold(string $text): string
    {
        return strtr($text, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue', 'ß' => 'ss', 'ẞ' => 'SS']);
    }
}
