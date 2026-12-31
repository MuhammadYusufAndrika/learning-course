<?php

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Learning\Enums\PublishStatus;
use App\Modules\Learning\Models\CefrLevel;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\GrammarTopic;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\Module;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** Mengambil materi yang boleh dilihat siswa. Yang belum terbit dianggap tidak ada (404). */
class MaterialFinder
{
    /** @return Builder<Course> */
    public function courses(?string $level = null): Builder
    {
        return Course::query()->visible()->with(['level', 'thumbnail'])
            ->when($level, fn (Builder $query, string $code) => $query->whereHas('level', fn (Builder $q) => $q->where('code', $code)))
            ->join('cefr_levels', 'cefr_levels.id', '=', 'courses.cefr_level_id')
            ->orderBy('cefr_levels.sort_order')->orderBy('courses.sort_order')->orderBy('courses.id')
            ->select('courses.*');
    }

    /**
     * Level yang aktif, masing-masing dengan course terbitnya.
     *
     * @return Collection<int, CefrLevel>
     */
    public function levels(): Collection
    {
        return CefrLevel::query()->active()
            ->with(['courses' => fn ($query) => $query->visible(), 'courses.level', 'courses.thumbnail'])->get();
    }

    public function course(string $publicId): Course
    {
        return Course::query()->visible()->where('public_id', $publicId)
            ->with([
                'level', 'thumbnail',
                'modules' => fn ($query) => $query->where('status', PublishStatus::Published),
                'modules.lessons' => fn ($query) => $query->where('status', PublishStatus::Published),
            ])->firstOrFail();
    }

    public function module(string $publicId): Module
    {
        return Module::query()->visible()->where('public_id', $publicId)
            ->with(['course', 'lessons' => fn ($query) => $query->where('status', PublishStatus::Published)])->firstOrFail();
    }

    public function lesson(string $publicId, ?User $user): Lesson
    {
        return $this->loadForDisplay(
            Lesson::query()->visible()->where('public_id', $publicId)->firstOrFail(),
            $user,
        );
    }

    public function loadForDisplay(Lesson $lesson, ?User $user): Lesson
    {
        return $lesson->load([
            'module.course.level',
            'contents' => fn ($query) => $query->where('status', PublishStatus::Published),
            'contents.media',
            'vocabularies.level', 'vocabularies.category', 'vocabularies.audio',
            'vocabularies.userStates' => fn ($query) => $query->where('user_id', $user?->id),
            'grammarTopics.level', 'grammarTopics.examples',
        ]);
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Lesson> dalam urutan id yang diminta
     */
    public function lessonsInOrder(array $ids): Collection
    {
        return Lesson::query()->visible()->with('module.course')->whereKey($ids)->get()
            ->sortBy(fn (Lesson $lesson) => array_search($lesson->id, $ids, true))->values();
    }

    /** @return Builder<GrammarTopic> */
    public function grammarTopics(?string $level = null): Builder
    {
        return GrammarTopic::query()->visible()->with('level')
            ->when($level, fn (Builder $query, string $code) => $query->whereHas('level', fn (Builder $q) => $q->where('code', $code)))
            ->join('cefr_levels', 'cefr_levels.id', '=', 'grammar_topics.cefr_level_id')
            ->orderBy('cefr_levels.sort_order')->orderBy('grammar_topics.sort_order')->orderBy('grammar_topics.id')
            ->select('grammar_topics.*');
    }

    public function grammarTopic(string $publicId): GrammarTopic
    {
        return GrammarTopic::query()->visible()->where('public_id', $publicId)->with(['level', 'examples'])->firstOrFail();
    }
}
