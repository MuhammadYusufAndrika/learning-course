<?php

namespace App\Modules\Learning\Services;

use App\Models\User;
use App\Modules\Learning\Contracts\LearningHistory;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Learning\Enums\LessonKind;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\LearningActivity;
use App\Modules\Learning\Models\LessonProgress;
use App\Modules\Learning\Models\UserVocabulary;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class LearningHistoryReader implements LearningHistory
{
    public function __construct(private readonly ProgressReader $progress) {}

    public function finished(User $user, ?string $since = null): array
    {
        return array_values($this->activities($user, $since)->whereIn('type', ActivityType::qualifying())->whereNotNull('subject_id')
            ->groupBy('type', 'subject_type', 'subject_id')->orderBy('at')
            ->toBase()->selectRaw('type, subject_type, subject_id, MIN(occurred_at) AS at')->get()
            ->map(fn (object $row) => [
                'type' => ActivityType::from($row->type),
                'subject_type' => (string) $row->subject_type,
                'subject_id' => (int) $row->subject_id,
                'at' => CarbonImmutable::parse($row->at, 'UTC'),
            ])->all());
    }

    public function secondsByDay(User $user, ?string $since = null): array
    {
        return $this->activities($user, $since)->groupBy('local_date')->orderBy('local_date')
            ->toBase()->selectRaw('local_date, SUM(seconds) AS seconds')->pluck('seconds', 'local_date')
            ->map(fn (mixed $seconds) => (int) $seconds)->all();
    }

    public function studyDays(User $user): array
    {
        return array_values($this->activities($user, null)->whereIn('type', ActivityType::qualifying())
            ->toBase()->distinct()->orderBy('local_date')->pluck('local_date')->map(fn (mixed $date) => (string) $date)->all());
    }

    public function dailyGoalSeconds(User $user): int
    {
        return (int) ($user->profile->daily_goal_minutes ?? ProgressReader::DEFAULT_GOAL_MINUTES) * 60;
    }

    public function milestones(User $user): array
    {
        $completed = LessonProgress::where('user_id', $user->id)->whereNotNull('first_completed_at');

        return [
            'lessons_completed' => (clone $completed)->count(),
            'grammar_lessons_completed' => (clone $completed)->whereRelation('lesson', 'content_type', LessonKind::Grammar)->count(),
            'conversations_completed' => $this->activities($user, null)->where('type', ActivityType::ConversationCompleted)->distinct()->count('subject_id'),
            'words_mastered' => $this->vocabularyBoxes($user)[count(UserVocabulary::INTERVALS)],
        ];
    }

    public function levelProgress(User $user): array
    {
        $levels = [];

        foreach (Course::query()->visible()->with('level')->get() as $course) {
            $code = (string) $course->level?->code;
            $progress = $this->progress->course($user, $course->id);
            $levels[$code] = [
                'completed' => ($levels[$code]['completed'] ?? 0) + $progress['completed'],
                'total' => ($levels[$code]['total'] ?? 0) + $progress['total'],
            ];
        }

        return $levels;
    }

    public function vocabularyBoxes(User $user): array
    {
        $counts = UserVocabulary::where('user_id', $user->id)->whereHas('vocabulary')
            ->groupBy('box')->toBase()->selectRaw('box, COUNT(*) AS words')->pluck('words', 'box');

        return array_map(fn (int $box) => (int) ($counts[$box] ?? 0), array_combine($boxes = array_keys(UserVocabulary::INTERVALS), $boxes));
    }

    /** @return Builder<LearningActivity> */
    private function activities(User $user, ?string $since): Builder
    {
        return LearningActivity::query()->where('user_id', $user->id)
            ->when($since, fn (Builder $query, string $date) => $query->where('local_date', '>=', $date));
    }
}
