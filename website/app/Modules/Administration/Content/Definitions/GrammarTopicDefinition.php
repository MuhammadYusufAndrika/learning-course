<?php

namespace App\Modules\Administration\Content\Definitions;

use App\Modules\Administration\Content\ContentDefinition;
use App\Modules\Administration\Content\Field;
use App\Modules\Administration\Content\QuestionForm;
use App\Modules\Assessment\Models\Exercise;
use App\Modules\Learning\Models\CefrLevel;
use App\Modules\Learning\Models\GrammarExample;
use App\Modules\Learning\Models\GrammarTopic;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class GrammarTopicDefinition extends ContentDefinition
{
    public function model(): string
    {
        return GrammarTopic::class;
    }

    public function singular(): string
    {
        return 'Grammar topic';
    }

    public function plural(): string
    {
        return 'Grammar';
    }

    public function hasLevel(): bool
    {
        return true;
    }

    public function fields(Model $record): array
    {
        $exercises = Exercise::whereNull('lesson_id')->orderBy('title')->get()
            ->map(fn (Exercise $exercise) => ['value' => $exercise->public_id, 'label' => $exercise->title])->all();

        return [
            Field::select('level', 'Level', QuestionForm::levels())->required(),
            Field::text('title', 'Title')->required(),
            Field::richText('explanation', 'Explanation')->required()
                ->help('# heading, - bullet, 1. number, > note, | cell | cell |, **bold**, *italic*'),
            Field::textarea('formula', 'Pattern', 1000)->help('For example: subject + verb + object.'),
            Field::textarea('notes', 'Notes', 2000),
            Field::repeater('examples', 'Examples', [
                Field::text('german', 'German', 500)->required(),
                Field::text('translation_id', 'Indonesian', 500)->required(),
                Field::text('translation_en', 'English', 500),
                Field::text('note', 'Note', 500),
            ]),
            Field::select('exercise', 'Exercise', array_values($exercises))->help('Only exercises outside lessons can be chosen.'),
            Field::number('sort_order', 'Order', 0, 1000)->required()->default(0),
        ];
    }

    public function values(Model $record): array
    {
        /** @var GrammarTopic $record */
        return [
            ...$record->only(['title', 'formula', 'notes', 'sort_order']),
            'level' => $record->level?->code,
            'explanation' => RichText::toSource($record->explanation),
            'examples' => $record->examples()->get()
                ->map(fn (GrammarExample $example) => $example->only(['german', 'translation_id', 'translation_en', 'note']))->all(),
            'exercise' => Exercise::whereKey($record->exercise_id)->value('public_id'),
        ];
    }

    public function save(Model $record, array $data): void
    {
        /** @var GrammarTopic $record */
        $record->fill([
            ...Arr::only($data, ['title', 'formula', 'notes', 'sort_order']),
            'cefr_level_id' => CefrLevel::where('code', $data['level'])->value('id'),
            'explanation' => RichText::parse($data['explanation']),
            'exercise_id' => Exercise::where('public_id', $data['exercise'])->value('id'),
        ])->save();

        $record->examples()->delete();

        foreach ($data['examples'] as $i => $example) {
            $record->examples()->create([...$example, 'sort_order' => $i]);
        }
    }

    public function title(Model $record): string
    {
        /** @var GrammarTopic $record */
        return $record->title;
    }

    public function detail(Model $record): string
    {
        /** @var GrammarTopic $record */
        return (string) $record->level?->code;
    }
}
