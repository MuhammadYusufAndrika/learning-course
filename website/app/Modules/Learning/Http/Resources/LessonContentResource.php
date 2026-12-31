<?php

namespace App\Modules\Learning\Http\Resources;

use App\Modules\Learning\Enums\ContentType;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonContent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LessonContent */
class LessonContentResource extends JsonResource
{
    public function __construct(LessonContent $content, private readonly Lesson $lesson)
    {
        parent::__construct($content);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'type' => $this->type->value,
            'title' => $this->title,
            'body' => match ($this->type) {
                ContentType::VocabularyList => ['items' => $this->vocabularies()],
                ContentType::Grammar => ['topic' => $this->grammarTopic()],
                default => $this->body,
            },
            'media' => $this->media?->toSummary(),
        ];
    }

    /** @return list<VocabularyResource> */
    private function vocabularies(): array
    {
        /** @var list<string> $ids */
        $ids = $this->body['ids'] ?? [];
        $words = $this->lesson->vocabularies->keyBy('public_id');

        return array_values(array_map(
            fn (string $id) => new VocabularyResource($words[$id]),
            array_filter($ids, fn (string $id) => isset($words[$id])),
        ));
    }

    private function grammarTopic(): ?GrammarTopicResource
    {
        $topic = $this->lesson->grammarTopics->firstWhere('public_id', $this->body['id'] ?? null);

        return $topic === null ? null : new GrammarTopicResource($topic);
    }
}
