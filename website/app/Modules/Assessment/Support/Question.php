<?php

namespace App\Modules\Assessment\Support;

use App\Modules\Assessment\Enums\QuestionType;
use Illuminate\Database\Eloquent\Model;

/**
 * Bentuk soal yang sama untuk exercise dan assessment.
 *
 * @phpstan-require-extends Model
 *
 * @property int $id
 * @property string $public_id
 * @property QuestionType $type
 * @property string $prompt
 * @property int|null $media_id
 * @property array<string, mixed> $answer_key
 * @property string|null $explanation
 * @property int $weight
 */
interface Question
{
    /** @return list<array{id: string, label: string, is_correct: bool, match_key: string|null}> */
    public function optionList(): array;

    public function levelId(): ?int;
}
