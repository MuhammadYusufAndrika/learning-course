<?php

namespace App\Modules\Administration\Content\Definitions;

use App\Modules\Administration\Content\ContentDefinition;
use App\Modules\Administration\Content\Field;
use App\Modules\Learning\Models\VocabularyCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class VocabularyCategoryDefinition extends ContentDefinition
{
    public function model(): string
    {
        return VocabularyCategory::class;
    }

    public function singular(): string
    {
        return 'Vocabulary category';
    }

    public function plural(): string
    {
        return 'Vocabulary categories';
    }

    public function hasStatus(): bool
    {
        return false;
    }

    public function fields(Model $record): array
    {
        return [
            Field::text('name', 'Name', 100)->required(),
            Field::number('sort_order', 'Order', 0, 1000)->required()->default(0),
        ];
    }

    public function values(Model $record): array
    {
        return $record->only(['name', 'sort_order']);
    }

    public function errors(Model $record, array $data): array
    {
        $slug = Str::slug($data['name']);
        $taken = VocabularyCategory::whereKeyNot($record->getKey())
            ->where(fn (Builder $query) => $query->where('name', $data['name'])->orWhere('slug', $slug))->exists();

        return $taken || $slug === '' ? ['name' => __('This name is already in use.')] : [];
    }

    public function save(Model $record, array $data): void
    {
        /** @var VocabularyCategory $record */
        $record->slug ??= Str::slug($data['name']);
        $record->fill($data)->save();
    }

    public function title(Model $record): string
    {
        /** @var VocabularyCategory $record */
        return $record->name;
    }

    public function query(string $search, ?string $level): Builder
    {
        return parent::query($search, null)->reorder('sort_order')->orderBy('name');
    }

    protected function searchable(): array
    {
        return ['name'];
    }
}
