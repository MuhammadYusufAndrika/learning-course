<?php

namespace App\Modules\Administration\Content\Definitions;

use App\Modules\Administration\Content\ContentDefinition;
use App\Modules\Administration\Content\Field;
use App\Modules\Learning\Models\CefrLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CefrLevelDefinition extends ContentDefinition
{
    public function model(): string
    {
        return CefrLevel::class;
    }

    public function singular(): string
    {
        return 'CEFR level';
    }

    public function plural(): string
    {
        return 'CEFR levels';
    }

    public function permission(): string
    {
        return 'cefr.manage';
    }

    public function hasStatus(): bool
    {
        return false;
    }

    /** Level dipakai semua materi dan hasil tes, jadi hanya bisa dinonaktifkan. */
    public function canDelete(): bool
    {
        return false;
    }

    public function fields(Model $record): array
    {
        return [
            Field::text('code', 'Code', 10)->required(),
            Field::text('name', 'Name', 100)->required(),
            Field::text('focus', 'Focus')->required(),
            Field::number('sort_order', 'Order', 0, 1000)->required()->default(0),
            Field::checkbox('is_active', 'Visible to students', default: true),
        ];
    }

    public function values(Model $record): array
    {
        return $record->only(['code', 'name', 'focus', 'sort_order', 'is_active']);
    }

    public function errors(Model $record, array $data): array
    {
        $taken = CefrLevel::where('code', $data['code'])->whereKeyNot($record->getKey())->exists();

        return $taken ? ['code' => __('This code is already in use.')] : [];
    }

    public function save(Model $record, array $data): void
    {
        $record->fill($data)->save();
    }

    public function title(Model $record): string
    {
        /** @var CefrLevel $record */
        return "{$record->code} - {$record->name}";
    }

    public function detail(Model $record): string
    {
        /** @var CefrLevel $record */
        return $record->is_active ? $record->focus : __('Hidden from students');
    }

    public function query(string $search, ?string $level): Builder
    {
        return parent::query($search, null)->reorder('sort_order');
    }

    protected function searchable(): array
    {
        return ['code', 'name'];
    }
}
