<?php

namespace App\Modules\Administration\Content\Definitions;

use App\Modules\Administration\Content\ContentDefinition;
use App\Modules\Administration\Content\Field;
use App\Modules\Assessment\Models\Exercise;
use App\Modules\Learning\Enums\AccessTier;
use App\Modules\Learning\Enums\CompletionType;
use App\Modules\Learning\Enums\ContentType;
use App\Modules\Learning\Enums\LessonKind;
use App\Modules\Learning\Enums\PublishStatus;
use App\Modules\Learning\Models\GrammarTopic;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonContent;
use App\Modules\Learning\Models\Vocabulary;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class LessonDefinition extends ContentDefinition
{
    public function model(): string
    {
        return Lesson::class;
    }

    public function singular(): string
    {
        return 'Lesson';
    }

    public function plural(): string
    {
        return 'Lessons';
    }

    public function standsAlone(): bool
    {
        return false;
    }

    public function parent(): array
    {
        return ['type' => 'modules', 'key' => 'module_id'];
    }

    public function childType(): string
    {
        return 'exercises';
    }

    public function fields(Model $record): array
    {
        /** @var Lesson $record */
        $topics = GrammarTopic::where('cefr_level_id', $record->module?->course?->cefr_level_id)->orderBy('title')->get()
            ->map(fn (GrammarTopic $topic) => ['value' => $topic->public_id, 'label' => $topic->title])->all();

        return [
            Field::text('title', 'Title')->required(),
            Field::textarea('description', 'Description'),
            Field::lines('objectives', 'Learning goals')->help('One goal per line.'),
            Field::number('estimated_minutes', 'Estimated minutes', 1, 600),
            Field::select('content_type', 'Focus', LessonKind::cases())->required()->default(LessonKind::Mixed),
            Field::select('access_tier', 'Access', AccessTier::cases())->required()->default(AccessTier::Free),
            Field::select('completion_type', 'Completed when', CompletionType::cases())->required()->default(CompletionType::Viewed),
            Field::number('min_percent', 'Minimum exercise score (%)', 1, 100)->required()->default(60)
                ->when('completion_type', CompletionType::ExercisePassed),
            Field::repeater('contents', 'Lesson content', [
                Field::select('type', 'Content type', ContentType::cases())->required()->default(ContentType::RichText),
                Field::text('title', 'Heading'),
                Field::richText('source', 'Text')->required()->when('type', ContentType::RichText)
                    ->help('# heading, - bullet, 1. number, > note, | cell | cell |, **bold**, *italic*'),
                Field::media('image', 'Image', 'image/')->required()->when('type', ContentType::Image),
                Field::media('audio', 'Audio', 'audio/')->required()->when('type', ContentType::Audio),
                Field::media('video', 'Video file', 'video/')->when('type', ContentType::Video),
                Field::text('youtube_id', 'YouTube video ID', 20)->when('type', ContentType::Video)
                    ->help('Used when there is no video file, for example dQw4w9WgXcQ.'),
                Field::media('file', 'File', '')->required()->when('type', ContentType::Download),
                Field::text('caption', 'Caption')->when('type', ContentType::Image),
                Field::textarea('transcript', 'Transcript')->when('type', ContentType::Audio, ContentType::Video),
                Field::text('name', 'File name shown to students')->required()->when('type', ContentType::Download),
                Field::vocabularies('words', 'Words')->required()->when('type', ContentType::VocabularyList),
                Field::select('grammar', 'Grammar topic', array_values($topics))->required()->when('type', ContentType::Grammar),
                Field::repeater('sentences', 'Sentences', [
                    Field::text('german', 'German', 500)->required(),
                    Field::text('translation', 'Translation', 500)->required(),
                    Field::text('note', 'Note', 500),
                ], min: 1)->required()->when('type', ContentType::ExampleSentences),
                Field::repeater('lines', 'Dialogue lines', [
                    Field::text('speaker', 'Speaker', 50)->required(),
                    Field::text('german', 'German', 500)->required(),
                    Field::text('translation', 'Translation', 500)->required(),
                ], min: 2)->required()->when('type', ContentType::Dialogue),
            ], max: 50),
        ];
    }

    public function values(Model $record): array
    {
        /** @var Lesson $record */
        return [
            ...$record->only(['title', 'description', 'estimated_minutes']),
            'objectives' => $record->objectives ?? [],
            'content_type' => $record->content_type->value,
            'access_tier' => $record->access_tier->value,
            'completion_type' => $record->completionType()->value,
            'min_percent' => $record->minimumPercent(),
            'contents' => $record->contents()->with('media')->get()->map(fn (LessonContent $content) => [
                'type' => $content->type->value,
                'title' => $content->title,
                'source' => RichText::toSource($content->body['blocks'] ?? []),
                'image' => $content->type === ContentType::Image ? $content->media?->public_id : null,
                'audio' => $content->type === ContentType::Audio ? $content->media?->public_id : null,
                'video' => $content->type === ContentType::Video ? $content->media?->public_id : null,
                'file' => $content->type === ContentType::Download ? $content->media?->public_id : null,
                'youtube_id' => $content->body['youtube_id'] ?? null,
                'caption' => $content->body['caption'] ?? null,
                'transcript' => $content->body['transcript'] ?? null,
                'name' => $content->body['name'] ?? null,
                'words' => $content->body['ids'] ?? [],
                'grammar' => $content->body['id'] ?? null,
                'sentences' => $content->body['items'] ?? [],
                'lines' => $content->body['lines'] ?? [],
            ])->all(),
        ];
    }

    public function errors(Model $record, array $data): array
    {
        $errors = [];

        foreach ($data['contents'] as $i => $content) {
            if ($content['type'] !== ContentType::Video->value) {
                continue;
            }

            if ($content['video'] === null && $content['youtube_id'] === null) {
                $errors["contents.$i.video"] = __('Choose a video file or fill in a YouTube video ID.');
            } elseif ($content['youtube_id'] !== null && preg_match('/^[\w-]{11}$/', $content['youtube_id']) !== 1) {
                $errors["contents.$i.youtube_id"] = __('A YouTube video ID has 11 characters.');
            }
        }

        return $errors;
    }

    public function save(Model $record, array $data): void
    {
        /** @var Lesson $record */
        $record->fill([
            ...Arr::only($data, ['title', 'description', 'objectives', 'estimated_minutes', 'content_type', 'access_tier']),
            'completion_rule' => $data['completion_type'] === CompletionType::ExercisePassed->value
                ? ['type' => $data['completion_type'], 'min_percent' => $data['min_percent']]
                : ['type' => $data['completion_type']],
        ])->save();

        $record->contents()->delete();

        foreach ($data['contents'] as $i => $content) {
            $record->contents()->create([
                'type' => $content['type'],
                'title' => $content['title'],
                'body' => $this->body($content),
                'media_id' => self::mediaId($content['image'] ?? $content['audio'] ?? $content['video'] ?? $content['file']),
                'sort_order' => $i,
            ]);
        }

        $words = array_values(array_unique(array_merge(...array_column($data['contents'], 'words'))));
        $ids = Vocabulary::whereIn('public_id', $words)->pluck('id', 'public_id');
        $sync = [];

        foreach ($words as $i => $word) {
            $sync[$ids[$word]] = ['sort_order' => $i];
        }

        $record->vocabularies()->sync($sync);
        $record->grammarTopics()->sync(
            GrammarTopic::whereIn('public_id', array_filter(array_column($data['contents'], 'grammar')))->pluck('id'),
        );
    }

    public function missing(Model $record): ?string
    {
        /** @var Lesson $record */
        $hasContent = $record->contents()->where('status', PublishStatus::Published)->exists();
        $hasExercise = Exercise::where('lesson_id', $record->id)->where('status', PublishStatus::Published)->exists();

        if (! $hasContent && ! $hasExercise) {
            return __('The lesson needs content or a published exercise.');
        }

        if ($record->completionType() === CompletionType::ExercisePassed && ! $hasExercise) {
            return __('This lesson is completed by passing an exercise, so it needs a published exercise.');
        }

        return null;
    }

    public function title(Model $record): string
    {
        /** @var Lesson $record */
        return $record->title;
    }

    public function detail(Model $record): string
    {
        /** @var Lesson $record */
        return __(ucfirst($record->access_tier->value));
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    private function body(array $content): array
    {
        return match (ContentType::from($content['type'])) {
            ContentType::RichText => ['blocks' => RichText::parse($content['source'])],
            ContentType::Image => ['caption' => $content['caption']],
            ContentType::Audio => ['transcript' => $content['transcript'], 'language' => 'de'],
            ContentType::Video => ['transcript' => $content['transcript'], 'youtube_id' => $content['video'] === null ? $content['youtube_id'] : null],
            ContentType::VocabularyList => ['ids' => $content['words']],
            ContentType::Grammar => ['id' => $content['grammar']],
            ContentType::ExampleSentences => ['items' => $content['sentences']],
            ContentType::Dialogue => ['lines' => $content['lines']],
            ContentType::Download => ['name' => $content['name']],
        };
    }
}
