<?php

namespace App\Modules\Administration\Content\Definitions;

use App\Modules\Administration\Content\ContentDefinition;
use App\Modules\Administration\Content\Field;
use App\Modules\Administration\Content\QuestionForm;
use App\Modules\Learning\Enums\AccessTier;
use App\Modules\Learning\Enums\PublishStatus;
use App\Modules\Learning\Models\CefrLevel;
use App\Modules\Learning\Models\Course;
use Illuminate\Database\Eloquent\Model;

class CourseDefinition extends ContentDefinition
{
    public function model(): string
    {
        return Course::class;
    }

    public function singular(): string
    {
        return 'Course';
    }

    public function plural(): string
    {
        return 'Courses';
    }

    public function childType(): string
    {
        return 'modules';
    }

    public function hasLevel(): bool
    {
        return true;
    }

    public function fields(Model $record): array
    {
        return [
            Field::select('level', 'Level', QuestionForm::levels())->required(),
            Field::text('title', 'Title')->required(),
            Field::textarea('description', 'Description')->required(),
            Field::media('thumbnail', 'Cover image', 'image/'),
            Field::lines('objectives', 'Learning goals')->help('One goal per line.'),
            Field::number('estimated_minutes', 'Estimated minutes', 1, 60000),
            Field::select('access_tier', 'Access', AccessTier::cases())->required()->default(AccessTier::Free)
                ->help('The first lesson of a premium course stays open as a sample.'),
            Field::number('sort_order', 'Order', 0, 1000)->required()->default(0),
        ];
    }

    public function values(Model $record): array
    {
        /** @var Course $record */
        return [
            ...$record->only(['title', 'description', 'estimated_minutes', 'sort_order']),
            'level' => $record->level?->code,
            'thumbnail' => $record->thumbnail?->public_id,
            'objectives' => $record->objectives ?? [],
            'access_tier' => $record->access_tier->value,
        ];
    }

    public function save(Model $record, array $data): void
    {
        $record->fill([
            'cefr_level_id' => CefrLevel::where('code', $data['level'])->value('id'),
            'title' => $data['title'],
            'description' => $data['description'],
            'thumbnail_media_id' => self::mediaId($data['thumbnail']),
            'objectives' => $data['objectives'],
            'estimated_minutes' => $data['estimated_minutes'],
            'access_tier' => $data['access_tier'],
            'sort_order' => $data['sort_order'],
        ])->save();
    }

    public function missing(Model $record): ?string
    {
        /** @var Course $record */
        $ready = $record->modules()->where('status', PublishStatus::Published)
            ->whereHas('lessons', fn ($query) => $query->where('status', PublishStatus::Published))->exists();

        if ($ready) {
            return null;
        }

        return __('The course needs a published module with a published lesson.');
    }

    public function title(Model $record): string
    {
        /** @var Course $record */
        return $record->title;
    }

    public function detail(Model $record): string
    {
        /** @var Course $record */
        return "{$record->level?->code} · ".__(ucfirst($record->access_tier->value));
    }
}
