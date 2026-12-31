<?php

namespace App\Modules\Administration\Content\Definitions;

use App\Modules\Administration\Content\ContentDefinition;
use App\Modules\Administration\Content\Field;
use App\Modules\Administration\Content\QuestionForm;
use App\Modules\Learning\Enums\PartOfSpeech;
use App\Modules\Learning\Models\CefrLevel;
use App\Modules\Learning\Models\Vocabulary;
use App\Modules\Learning\Models\VocabularyCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class VocabularyDefinition extends ContentDefinition
{
    private const array COLUMNS = ['german', 'plural', 'translation_id', 'translation_en', 'example_de', 'example_id'];

    public function model(): string
    {
        return Vocabulary::class;
    }

    public function singular(): string
    {
        return 'Word';
    }

    public function plural(): string
    {
        return 'Vocabulary';
    }

    public function hasStatus(): bool
    {
        return false;
    }

    public function hasLevel(): bool
    {
        return true;
    }

    public function fields(Model $record): array
    {
        $categories = VocabularyCategory::orderBy('sort_order')->orderBy('name')->get()
            ->map(fn (VocabularyCategory $category) => ['value' => $category->slug, 'label' => $category->name])->all();

        return [
            Field::text('german', 'German', 150)->required()->help('Without the article.'),
            Field::select('part_of_speech', 'Part of speech', PartOfSpeech::cases())->required()->default(PartOfSpeech::Noun),
            Field::select('article', 'Article', array_map(fn (string $article) => ['value' => $article, 'label' => $article], ['der', 'die', 'das']))
                ->when('part_of_speech', PartOfSpeech::Noun),
            Field::text('plural', 'Plural', 150)->when('part_of_speech', PartOfSpeech::Noun),
            Field::text('translation_id', 'Indonesian', 150)->required(),
            Field::text('translation_en', 'English', 150),
            Field::select('level', 'Level', QuestionForm::levels())->required(),
            Field::select('category', 'Category', array_values($categories)),
            Field::text('example_de', 'Example sentence', 500),
            Field::text('example_id', 'Example translation', 500),
            Field::media('audio', 'Pronunciation audio', 'audio/'),
        ];
    }

    public function values(Model $record): array
    {
        /** @var Vocabulary $record */
        return [
            ...$record->only([...self::COLUMNS, 'article']),
            'part_of_speech' => $record->part_of_speech->value,
            'level' => $record->level?->code,
            'category' => $record->category?->slug,
            'audio' => $record->audio?->public_id,
        ];
    }

    public function errors(Model $record, array $data): array
    {
        $taken = $this->same($data)->whereKeyNot($record->getKey())->exists();

        return $taken ? ['german' => __('This word with the same meaning already exists.')] : [];
    }

    public function save(Model $record, array $data): void
    {
        // Kata yang pernah dihapus dipulihkan, supaya riwayat hafalan siswa ikut kembali.
        $deleted = $this->same($data)->onlyTrashed()->whereKeyNot($record->getKey())->first();

        if ($deleted !== null) {
            if ($record->exists) {
                $deleted->forceDelete();
            } else {
                $record->setRawAttributes($deleted->getAttributes(), true);
                $record->exists = true;
                $record->setAttribute('deleted_at', null);
            }
        }

        $record->fill([
            ...Arr::only($data, [...self::COLUMNS, 'article', 'part_of_speech']),
            'cefr_level_id' => CefrLevel::where('code', $data['level'])->value('id'),
            'category_id' => VocabularyCategory::where('slug', $data['category'])->value('id'),
            'audio_media_id' => self::mediaId($data['audio']),
        ])->save();
    }

    public function title(Model $record): string
    {
        /** @var Vocabulary $record */
        return trim("{$record->article} {$record->german}");
    }

    public function detail(Model $record): string
    {
        /** @var Vocabulary $record */
        return "{$record->level?->code} · {$record->translation_id}";
    }

    protected function searchable(): array
    {
        return ['german', 'translation_id', 'translation_en'];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Builder<Vocabulary>
     */
    private function same(array $data): Builder
    {
        return Vocabulary::where(Arr::only($data, ['german', 'part_of_speech', 'translation_id']));
    }
}
