<?php

namespace App\Modules\Assessment\Grading;

/** Hasil satu soal. `isCorrect` null berarti menunggu penilaian. */
final readonly class Grade
{
    /** @param list<string> $notes kode catatan untuk siswa */
    public function __construct(
        public ?bool $isCorrect,
        public float $ratio,
        public array $notes = [],
    ) {}

    /** @param list<string> $notes */
    public static function correct(array $notes = []): self
    {
        return new self(true, 1, $notes);
    }

    public static function wrong(): self
    {
        return new self(false, 0);
    }

    public static function pending(): self
    {
        return new self(null, 0, ['pending']);
    }
}
