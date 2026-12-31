<?php

namespace App\Modules\Administration\Content\Definitions;

use App\Modules\Administration\Content\ContentDefinition;
use App\Modules\Administration\Content\Field;
use App\Modules\Administration\Content\QuestionForm;
use App\Modules\Conversation\Models\AiTutor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class AiTutorDefinition extends ContentDefinition
{
    /** Suara yang cocok untuk bahasa Jerman menurut dokumentasi OpenAI. */
    private const array OPENAI_VOICES = ['nuri', 'juni', 'flitz'];

    private const array GEMINI_VOICES = ['Sulafat', 'Aoede', 'Kore', 'Leda', 'Zephyr', 'Charon', 'Puck', 'Orus', 'Fenrir'];

    public function model(): string
    {
        return AiTutor::class;
    }

    public function singular(): string
    {
        return 'AI tutor';
    }

    public function plural(): string
    {
        return 'AI tutors';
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
            Field::text('name', 'Name', 60)->required(),
            Field::textarea('description', 'Description', 300)->required()->help('Shown to students when they choose a tutor.'),
            Field::textarea('persona', 'Persona for the AI', 2000)->required()
                ->help('In English. Who the tutor is and how they talk. Students never see this.'),
            Field::select('gender', 'Gender', [
                ['value' => 'female', 'label' => __('Female')], ['value' => 'male', 'label' => __('Male')], ['value' => 'neutral', 'label' => __('Neutral')],
            ])->required(),
            Field::select('voice_openai', 'Voice at OpenAI', self::voices(self::OPENAI_VOICES))->required(),
            Field::select('voice_gemini', 'Voice at Gemini', self::voices(self::GEMINI_VOICES))->required(),
            Field::lines('recommended_levels', 'Recommended levels', 6)->help('One level per line, for example A1.'),
            Field::media('avatar', 'Picture', 'image/'),
            Field::checkbox('is_active', 'Can be chosen', true),
            Field::number('sort_order', 'Order', 0, 1000)->required()->default(0),
        ];
    }

    public function values(Model $record): array
    {
        /** @var AiTutor $record */
        return [
            ...$record->only(['name', 'description', 'persona', 'gender', 'is_active', 'sort_order']),
            'voice_openai' => $record->voices['openai'] ?? '',
            'voice_gemini' => $record->voices['gemini'] ?? '',
            'recommended_levels' => $record->recommended_levels ?? [],
            'avatar' => $record->avatar?->public_id,
        ];
    }

    public function errors(Model $record, array $data): array
    {
        $unknown = array_diff($data['recommended_levels'], array_column(QuestionForm::levels(), 'value'));

        return $unknown === [] ? [] : ['recommended_levels' => __('Unknown level: :levels', ['levels' => implode(', ', $unknown)])];
    }

    public function save(Model $record, array $data): void
    {
        /** @var AiTutor $record */
        $record->fill([
            ...Arr::only($data, ['name', 'description', 'persona', 'gender', 'is_active', 'sort_order', 'recommended_levels']),
            'voices' => ['openai' => $data['voice_openai'], 'gemini' => $data['voice_gemini']],
            'avatar_media_id' => self::mediaId($data['avatar']),
        ])->save();
    }

    public function title(Model $record): string
    {
        /** @var AiTutor $record */
        return $record->name;
    }

    public function detail(Model $record): string
    {
        /** @var AiTutor $record */
        return $record->is_active ? implode(', ', $record->recommended_levels ?? []) : __('Hidden from students');
    }

    protected function searchable(): array
    {
        return ['name'];
    }

    /**
     * @param  list<string>  $names
     * @return list<array{value: string, label: string}>
     */
    private static function voices(array $names): array
    {
        return array_map(fn (string $name) => ['value' => $name, 'label' => $name], $names);
    }
}
