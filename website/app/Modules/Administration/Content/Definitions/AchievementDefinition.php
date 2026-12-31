<?php

namespace App\Modules\Administration\Content\Definitions;

use App\Modules\Administration\Content\ContentDefinition;
use App\Modules\Administration\Content\Field;
use App\Modules\Administration\Content\QuestionForm;
use App\Modules\Analytics\Enums\AchievementIcon;
use App\Modules\Analytics\Enums\AchievementMetric;
use App\Modules\Analytics\Models\Achievement;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AchievementDefinition extends ContentDefinition
{
    public function model(): string
    {
        return Achievement::class;
    }

    public function singular(): string
    {
        return 'Achievement';
    }

    public function plural(): string
    {
        return 'Achievements';
    }

    public function hasStatus(): bool
    {
        return false;
    }

    /** Siswa yang sudah mendapatkannya tetap memilikinya, jadi hanya bisa dihentikan. */
    public function canDelete(): bool
    {
        return false;
    }

    public function fields(Model $record): array
    {
        return [
            Field::text('name', 'Name', 100)->required(),
            Field::text('description', 'Description', 300)->required()->help('Tells students what to do. For example: Finish one lesson.'),
            Field::select('icon', 'Icon', self::options(AchievementIcon::cases()))->required(),
            Field::select('metric', 'What is counted', self::options(AchievementMetric::cases()))->required(),
            Field::number('target', 'How many', 1, 100_000)->help('Leave empty when all lessons of one level are counted.'),
            Field::select('level', 'Level', QuestionForm::levels())->help('Only when all lessons of one level are counted.'),
            Field::number('xp_reward', 'Extra XP', 0, 10_000)->required()->default(0),
            Field::checkbox('is_active', 'Can be earned', true),
            Field::number('sort_order', 'Order', 0, 1000)->required()->default(0),
        ];
    }

    public function values(Model $record): array
    {
        /** @var Achievement $record */
        return [
            ...$record->only(['name', 'description', 'target', 'level', 'xp_reward', 'is_active', 'sort_order']),
            'icon' => $record->icon->value,
            'metric' => $record->metric->value,
        ];
    }

    public function errors(Model $record, array $data): array
    {
        return match (true) {
            $data['metric'] === AchievementMetric::LevelCompleted->value => $data['level'] === null ? ['level' => __('Choose a level.')] : [],
            $data['target'] === null => ['target' => __('Enter how many are needed.')],
            default => [],
        };
    }

    public function save(Model $record, array $data): void
    {
        $countsLevel = $data['metric'] === AchievementMetric::LevelCompleted->value;

        $record->fill([
            ...$data,
            'target' => $countsLevel ? null : $data['target'],
            'level' => $countsLevel ? $data['level'] : null,
        ])->save();
    }

    public function title(Model $record): string
    {
        /** @var Achievement $record */
        return $record->name;
    }

    public function detail(Model $record): string
    {
        /** @var Achievement $record */
        return implode(' · ', array_filter([
            __($record->metric->label()).': '.($record->level ?? $record->target),
            "{$record->xp_reward} XP",
            $record->is_active ? null : (string) __('Stopped'),
        ]));
    }

    public function query(string $search, ?string $level): Builder
    {
        return parent::query($search, null)->reorder('sort_order')->orderBy('id');
    }

    protected function searchable(): array
    {
        return ['name', 'description'];
    }

    /**
     * @param  list<AchievementIcon>|list<AchievementMetric>  $cases
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $cases): array
    {
        return array_map(fn (BackedEnum $case) => ['value' => (string) $case->value, 'label' => (string) __($case->label())], $cases);
    }
}
