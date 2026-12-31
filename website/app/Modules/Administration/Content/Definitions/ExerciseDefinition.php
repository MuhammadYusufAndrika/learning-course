<?php

namespace App\Modules\Administration\Content\Definitions;

use App\Modules\Administration\Content\ContentDefinition;
use App\Modules\Administration\Content\Field;
use App\Modules\Administration\Content\QuestionForm;
use App\Modules\Assessment\Enums\ExerciseType;
use App\Modules\Assessment\Enums\QuestionType;
use App\Modules\Assessment\Models\Exercise;
use App\Modules\Assessment\Models\ExerciseQuestion;
use App\Modules\Learning\Enums\AccessTier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class ExerciseDefinition extends ContentDefinition
{
    public function model(): string
    {
        return Exercise::class;
    }

    public function singular(): string
    {
        return 'Exercise';
    }

    public function plural(): string
    {
        return 'Exercises';
    }

    public function parent(): array
    {
        return ['type' => 'lessons', 'key' => 'lesson_id'];
    }

    public function fields(Model $record): array
    {
        return [
            Field::text('title', 'Title')->required(),
            Field::textarea('instruction', 'Instruction', 1000),
            Field::select('type', 'Exercise type', ExerciseType::cases())->required()->default(ExerciseType::MultipleChoice)
                ->help('Listening, vocabulary quiz, and grammar quiz may mix question types. The others use only their own.'),
            Field::checkbox('shuffle_questions', 'Shuffle questions', default: true),
            Field::number('max_attempts', 'Maximum attempts', 1, 100)->help('Leave empty for unlimited attempts.'),
            Field::select('access_tier', 'Access', AccessTier::cases())->required()->default(AccessTier::Free),
            QuestionForm::field(QuestionType::cases()),
        ];
    }

    public function values(Model $record): array
    {
        /** @var Exercise $record */
        return [
            ...$record->only(['title', 'instruction', 'shuffle_questions', 'max_attempts']),
            'type' => $record->type->value,
            'access_tier' => $record->access_tier->value,
            'questions' => $record->questions()->with('options')->get()
                ->map(fn (ExerciseQuestion $question) => QuestionForm::values($question))->all(),
        ];
    }

    public function errors(Model $record, array $data): array
    {
        $errors = QuestionForm::errors($data['questions']);
        $allowed = array_column(ExerciseType::from($data['type'])->questionTypes(), 'value');

        foreach ($data['questions'] as $i => $question) {
            if (! in_array($question['type'], $allowed, true)) {
                $errors["questions.$i.type"] = __('This question type does not fit the exercise type.');
            }

            if ($data['type'] === ExerciseType::Listening->value && $question['media'] === null) {
                $errors["questions.$i.media"] = __('Every listening question needs audio.');
            }
        }

        return $errors;
    }

    public function save(Model $record, array $data): void
    {
        /** @var Exercise $record */
        $record->fill(Arr::except($data, 'questions'))->save();

        $kept = [];

        foreach ($data['questions'] as $i => $row) {
            // Soal lama diperbarui di tempat karena jawaban siswa merujuk kepadanya.
            $question = $record->questions()->firstOrNew(['public_id' => $row['id'] ?? '']);
            $question->public_id = $question->exists ? $question->public_id : $question->newUniqueId();
            $question->fill([...QuestionForm::attributes($row), 'sort_order' => $i])->save();
            $question->options()->delete();

            foreach (QuestionForm::options($row) as $j => $option) {
                $question->options()->create([...$option, 'sort_order' => $j]);
            }

            $kept[] = $question->id;
        }

        $record->questions()->whereKeyNot($kept)->get()->each->delete();
    }

    public function missing(Model $record): ?string
    {
        /** @var Exercise $record */
        if ($record->questions()->exists()) {
            return null;
        }

        return __('The exercise needs at least one question.');
    }

    public function title(Model $record): string
    {
        /** @var Exercise $record */
        return $record->title;
    }

    public function detail(Model $record): string
    {
        /** @var Exercise $record */
        return __(':type, :count questions', ['type' => __(str($record->type->value)->headline()->toString()), 'count' => $record->questions()->count()]);
    }

    /** Latihan di dalam lesson dikelola dari lesson-nya. */
    public function query(string $search, ?string $level): Builder
    {
        return parent::query($search, null)->whereNull('lesson_id');
    }
}
