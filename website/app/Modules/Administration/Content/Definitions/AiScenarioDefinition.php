<?php

namespace App\Modules\Administration\Content\Definitions;

use App\Modules\Administration\Content\ContentDefinition;
use App\Modules\Administration\Content\Field;
use App\Modules\Administration\Content\QuestionForm;
use App\Modules\Conversation\Enums\ConversationMode;
use App\Modules\Conversation\Models\AiScenario;
use App\Modules\Learning\Models\CefrLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class AiScenarioDefinition extends ContentDefinition
{
    public function model(): string
    {
        return AiScenario::class;
    }

    public function singular(): string
    {
        return 'AI scenario';
    }

    public function plural(): string
    {
        return 'AI scenarios';
    }

    public function permission(): string
    {
        return 'ai.manage';
    }

    public function viewPermission(): string
    {
        return 'ai.manage';
    }

    public function hasStatus(): bool
    {
        return false;
    }

    public function fields(Model $record): array
    {
        return [
            Field::text('title', 'Title')->required(),
            Field::textarea('description', 'Description', 300)->required()->help('Shown to students when they choose a topic.'),
            Field::select('mode', 'Mode', [
                ['value' => ConversationMode::Guided->value, 'label' => __('Guided practice')],
                ['value' => ConversationMode::Roleplay->value, 'label' => __('Role play')],
            ])->required(),
            Field::select('level_from', 'From level', QuestionForm::levels())->required(),
            Field::select('level_to', 'To level', QuestionForm::levels())->required(),
            Field::text('user_role', 'Role of the student')->help('Students see this. For example: a guest in a restaurant.'),
            Field::text('tutor_role', 'Role of the tutor')->help('For example: a friendly waiter.'),
            Field::textarea('opening_line', 'First sentence of the tutor', 500)->help('In German. Leave empty to let the tutor decide.'),
            Field::lines('goals', 'Goals', 8)->help('One goal per line. The tutor leads towards them and students see them.'),
            Field::checkbox('is_active', 'Can be chosen', true),
            Field::number('sort_order', 'Order', 0, 1000)->required()->default(0),
        ];
    }

    public function values(Model $record): array
    {
        /** @var AiScenario $record */
        return [
            ...$record->only(['title', 'description', 'user_role', 'tutor_role', 'opening_line', 'is_active', 'sort_order']),
            'mode' => $record->mode->value,
            'level_from' => $this->code($record->cefr_min_id),
            'level_to' => $this->code($record->cefr_max_id),
            'goals' => $record->goals ?? [],
        ];
    }

    public function errors(Model $record, array $data): array
    {
        $order = CefrLevel::pluck('sort_order', 'code');
        $errors = [];

        if ($order[$data['level_from']] > $order[$data['level_to']]) {
            $errors['level_to'] = (string) __('The highest level must not be below the lowest level.');
        }

        if ($data['mode'] === ConversationMode::Roleplay->value && ($data['tutor_role'] === null || $data['user_role'] === null)) {
            $errors['tutor_role'] = (string) __('A role play needs both roles.');
        }

        return $errors;
    }

    public function save(Model $record, array $data): void
    {
        /** @var AiScenario $record */
        $record->fill([
            ...Arr::only($data, ['title', 'description', 'mode', 'user_role', 'tutor_role', 'opening_line', 'goals', 'is_active', 'sort_order']),
            'cefr_min_id' => CefrLevel::where('code', $data['level_from'])->value('id'),
            'cefr_max_id' => CefrLevel::where('code', $data['level_to'])->value('id'),
        ])->save();
    }

    public function title(Model $record): string
    {
        /** @var AiScenario $record */
        return $record->title;
    }

    public function detail(Model $record): string
    {
        /** @var AiScenario $record */
        $detail = [
            $record->mode === ConversationMode::Guided ? __('Guided practice') : __('Role play'),
            "{$this->code($record->cefr_min_id)}-{$this->code($record->cefr_max_id)}",
            $record->is_active ? null : __('Hidden from students'),
        ];

        return implode(' · ', array_filter($detail));
    }

    private function code(int $id): string
    {
        return (string) CefrLevel::whereKey($id)->value('code');
    }
}
