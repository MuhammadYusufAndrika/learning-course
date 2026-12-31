<?php

namespace App\Modules\Administration\Content\Definitions;

use App\Modules\Administration\Content\ContentDefinition;
use App\Modules\Administration\Content\Field;
use App\Modules\Administration\Content\QuestionForm;
use App\Modules\Assessment\Enums\AssessmentType;
use App\Modules\Assessment\Enums\QuestionType;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentQuestion;
use App\Modules\Learning\Enums\AccessTier;
use App\Modules\Learning\Models\CefrLevel;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\Module;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class AssessmentDefinition extends ContentDefinition
{
    public function model(): string
    {
        return Assessment::class;
    }

    public function singular(): string
    {
        return 'Test';
    }

    public function plural(): string
    {
        return 'Tests';
    }

    public function fields(Model $record): array
    {
        $courses = Course::with('level')->orderBy('title')->get()
            ->map(fn (Course $course) => ['value' => $course->public_id, 'label' => "{$course->level?->code} · {$course->title}"])->all();
        $modules = Module::with('course')->orderBy('course_id')->orderBy('sort_order')->get()
            ->map(fn (Module $module) => ['value' => $module->public_id, 'label' => "{$module->course?->title} · {$module->title}"])->all();

        return [
            Field::select('type', 'Test type', AssessmentType::cases())->required()->default(AssessmentType::Module),
            Field::select('level', 'Level', QuestionForm::levels())->required()->when('type', AssessmentType::Level),
            Field::select('course', 'Course', array_values($courses))->required()->when('type', AssessmentType::Course),
            Field::select('module', 'Module', array_values($modules))->required()->when('type', AssessmentType::Module),
            Field::text('title', 'Title')->required(),
            Field::textarea('description', 'Description'),
            Field::number('time_limit_minutes', 'Time limit in minutes', 1, 300)->required()->default(20),
            Field::number('questions_per_attempt', 'Questions per attempt', 1, 200)->required()->default(10)
                ->help('Drawn at random from the questions below. A placement test divides them evenly over its levels.'),
            Field::number('passing_score', 'Passing score (%)', 1, 100)->required()->default(60)
                ->when('type', AssessmentType::Level, AssessmentType::Course, AssessmentType::Module),
            Field::number('max_attempts', 'Maximum attempts', 1, 100)->help('Leave empty for unlimited attempts.'),
            Field::select('access_tier', 'Access', AccessTier::cases())->required()->default(AccessTier::Free)
                ->when('type', AssessmentType::Level, AssessmentType::Course, AssessmentType::Module),
            QuestionForm::field(QuestionType::closed(), withLevel: true),
        ];
    }

    public function values(Model $record): array
    {
        /** @var Assessment $record */
        return [
            ...$record->only(['title', 'description', 'questions_per_attempt', 'passing_score', 'max_attempts']),
            'type' => $record->type->value,
            'level' => CefrLevel::whereKey($record->cefr_level_id)->value('code'),
            'course' => Course::whereKey($record->course_id)->value('public_id'),
            'module' => Module::whereKey($record->module_id)->value('public_id'),
            'time_limit_minutes' => intdiv($record->time_limit_seconds, 60),
            'access_tier' => $record->access_tier->value,
            'questions' => $record->questions()->get()->map(fn (AssessmentQuestion $question) => QuestionForm::values($question))->all(),
        ];
    }

    public function errors(Model $record, array $data): array
    {
        $errors = QuestionForm::errors($data['questions']);

        if ($data['type'] === AssessmentType::Placement->value) {
            foreach ($data['questions'] as $i => $question) {
                if ($question['level'] === null) {
                    $errors["questions.$i.level"] = __('Every placement question needs a level.');
                }
            }
        }

        return $errors;
    }

    public function save(Model $record, array $data): void
    {
        /** @var Assessment $record */
        $module = Module::where('public_id', $data['module'])->first();
        $course = $module->course ?? Course::where('public_id', $data['course'])->first();
        $levels = CefrLevel::pluck('id', 'code');

        $record->fill([
            ...Arr::only($data, ['type', 'title', 'description', 'questions_per_attempt', 'max_attempts']),
            'cefr_level_id' => $course->cefr_level_id ?? $levels[$data['level']] ?? null,
            'course_id' => $course?->id,
            'module_id' => $module?->id,
            'time_limit_seconds' => $data['time_limit_minutes'] * 60,
            'passing_score' => $data['passing_score'] ?? 60,
            'access_tier' => $data['access_tier'] ?? AccessTier::Free,
        ])->save();

        $kept = [];

        foreach ($data['questions'] as $row) {
            $question = $record->questions()->firstOrNew(['public_id' => $row['id'] ?? '']);
            $question->public_id = $question->exists ? $question->public_id : $question->newUniqueId();
            $question->fill([
                ...QuestionForm::attributes($row),
                'cefr_level_id' => $levels[$row['level']] ?? null,
                'options' => array_map(fn (array $option) => ['id' => (string) Str::ulid(), ...$option], QuestionForm::options($row)),
            ])->save();
            $kept[] = $question->id;
        }

        $record->questions()->whereKeyNot($kept)->get()->each->delete();
    }

    public function missing(Model $record): ?string
    {
        /** @var Assessment $record */
        $perLevel = $record->questions()->toBase()->reorder()->selectRaw('cefr_level_id, count(*) as total')
            ->groupBy('cefr_level_id')->pluck('total', 'cefr_level_id');

        if ($record->type !== AssessmentType::Placement) {
            if ($perLevel->sum() >= $record->questions_per_attempt) {
                return null;
            }

            return __('The test needs at least :count questions.', ['count' => $record->questions_per_attempt]);
        }

        $needed = intdiv($record->questions_per_attempt, max(1, $perLevel->count()));

        if ($perLevel->isNotEmpty() && $needed > 0 && $perLevel->min() >= $needed) {
            return null;
        }

        return __('The placement test needs at least :count questions for every level it covers.', ['count' => max(1, $needed)]);
    }

    public function title(Model $record): string
    {
        /** @var Assessment $record */
        return $record->title;
    }

    public function detail(Model $record): string
    {
        /** @var Assessment $record */
        return __(':type, :count questions', ['type' => __(ucfirst($record->type->value)), 'count' => $record->questions()->count()]);
    }
}
