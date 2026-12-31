<?php

namespace App\Modules\Administration\Content;

use App\Modules\Administration\Content\Definitions\AchievementDefinition;
use App\Modules\Administration\Content\Definitions\AiScenarioDefinition;
use App\Modules\Administration\Content\Definitions\AiTutorDefinition;
use App\Modules\Administration\Content\Definitions\AssessmentDefinition;
use App\Modules\Administration\Content\Definitions\CefrLevelDefinition;
use App\Modules\Administration\Content\Definitions\CourseDefinition;
use App\Modules\Administration\Content\Definitions\ExerciseDefinition;
use App\Modules\Administration\Content\Definitions\GrammarTopicDefinition;
use App\Modules\Administration\Content\Definitions\LessonDefinition;
use App\Modules\Administration\Content\Definitions\ModuleDefinition;
use App\Modules\Administration\Content\Definitions\VocabularyCategoryDefinition;
use App\Modules\Administration\Content\Definitions\VocabularyDefinition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class ContentRegistry
{
    public const array TYPES = [
        'cefr-levels' => CefrLevelDefinition::class,
        'courses' => CourseDefinition::class,
        'modules' => ModuleDefinition::class,
        'lessons' => LessonDefinition::class,
        'exercises' => ExerciseDefinition::class,
        'vocabularies' => VocabularyDefinition::class,
        'vocabulary-categories' => VocabularyCategoryDefinition::class,
        'grammar-topics' => GrammarTopicDefinition::class,
        'assessments' => AssessmentDefinition::class,
        'achievements' => AchievementDefinition::class,
        'ai-tutors' => AiTutorDefinition::class,
        'ai-scenarios' => AiScenarioDefinition::class,
    ];

    public static function get(string $type): ContentDefinition
    {
        $class = self::TYPES[$type] ?? null;
        abort_if($class === null, 404);

        return app($class);
    }

    public static function find(string $type, string $key): Model
    {
        $model = self::get($type)->model();
        $record = $model::query()->where((new $model)->getRouteKeyName(), $key)->first();

        return $record ?? throw (new ModelNotFoundException)->setModel($model, [$key]);
    }
}
