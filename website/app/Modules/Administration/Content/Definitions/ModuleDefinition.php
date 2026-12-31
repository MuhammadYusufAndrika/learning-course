<?php

namespace App\Modules\Administration\Content\Definitions;

use App\Modules\Administration\Content\ContentDefinition;
use App\Modules\Administration\Content\Field;
use App\Modules\Learning\Enums\PublishStatus;
use App\Modules\Learning\Models\Module;
use Illuminate\Database\Eloquent\Model;

class ModuleDefinition extends ContentDefinition
{
    public function model(): string
    {
        return Module::class;
    }

    public function singular(): string
    {
        return 'Module';
    }

    public function plural(): string
    {
        return 'Modules';
    }

    public function standsAlone(): bool
    {
        return false;
    }

    public function parent(): array
    {
        return ['type' => 'courses', 'key' => 'course_id'];
    }

    public function childType(): string
    {
        return 'lessons';
    }

    public function fields(Model $record): array
    {
        return [
            Field::text('title', 'Title')->required(),
            Field::textarea('description', 'Description'),
            Field::lines('objectives', 'Learning goals')->help('One goal per line.'),
            Field::number('estimated_minutes', 'Estimated minutes', 1, 60000),
        ];
    }

    public function values(Model $record): array
    {
        /** @var Module $record */
        return [
            ...$record->only(['title', 'description', 'estimated_minutes']),
            'objectives' => $record->objectives ?? [],
        ];
    }

    public function save(Model $record, array $data): void
    {
        $record->fill($data)->save();
    }

    public function missing(Model $record): ?string
    {
        /** @var Module $record */
        if ($record->lessons()->where('status', PublishStatus::Published)->exists()) {
            return null;
        }

        return __('The module needs a published lesson.');
    }

    public function title(Model $record): string
    {
        /** @var Module $record */
        return $record->title;
    }
}
