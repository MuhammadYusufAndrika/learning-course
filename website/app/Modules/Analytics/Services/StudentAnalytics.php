<?php

namespace App\Modules\Analytics\Services;

use App\Models\User;
use App\Modules\Assessment\Contracts\PracticeHistory;
use App\Modules\Conversation\Contracts\ConversationHistory;
use App\Modules\Learning\Contracts\LearningHistory;
use App\Modules\Learning\Contracts\PracticeCatalog;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Subscription\Contracts\EntitlementGate;
use App\Modules\Subscription\Enums\Feature;
use Carbon\CarbonImmutable;

/**
 * Analitik belajar (PRD 8.2). Paket tanpa analitik lengkap melihat tujuh hari terakhir tanpa rincian nilai.
 *
 * @phpstan-import-type AssessmentResult from PracticeCatalog
 * @phpstan-import-type ExerciseScore from PracticeHistory
 *
 * @phpstan-type AnalyticsDetails array{exercise_types: list<array{type: string, percent: int, attempts: int}>, grammar: list<ExerciseScore>, assessments: list<AssessmentResult>, skills: array<string, int>, vocabulary_boxes: list<int>}
 */
class StudentAnalytics
{
    public const array RANGES = [7, 30, 90];

    private const int DEFAULT = 30;

    public function __construct(
        private readonly LearningHistory $history,
        private readonly PracticeHistory $practice,
        private readonly ConversationHistory $conversations,
        private readonly EntitlementGate $gate,
    ) {}

    /** @return array{range: int, ranges: list<int>, is_full: bool, daily_goal_seconds: int, days: list<array{date: string, seconds: int}>, totals: array{seconds: int, active_days: int, lessons: int, exercises: int, assessments: int, conversations: int, conversation_seconds: int}, details: AnalyticsDetails|null} */
    public function report(User $user, int $range): array
    {
        $isFull = $this->gate->allows($user, Feature::FullAnalytics);
        $ranges = $isFull ? self::RANGES : [self::RANGES[0]];
        $range = in_array($range, $ranges, true) ? $range : ($isFull ? self::DEFAULT : self::RANGES[0]);
        $from = CarbonImmutable::now($user->timezone)->startOfDay()->subDays($range - 1);
        $studied = $this->history->secondsByDay($user, $from->toDateString());
        $finished = array_count_values(array_map(fn (array $row) => $row['type']->value, $this->history->finished($user, $from->toDateString())));
        $talked = $this->conversations->usage($user, $from->utc());

        return [
            'range' => $range,
            'ranges' => $ranges,
            'is_full' => $isFull,
            'daily_goal_seconds' => $this->history->dailyGoalSeconds($user),
            'days' => array_map(fn (int $day) => [
                'date' => $date = $from->addDays($day)->toDateString(),
                'seconds' => $studied[$date] ?? 0,
            ], range(0, $range - 1)),
            'totals' => [
                'seconds' => array_sum($studied),
                'active_days' => count($studied),
                'lessons' => $finished[ActivityType::LessonCompleted->value] ?? 0,
                'exercises' => $finished[ActivityType::ExerciseSubmitted->value] ?? 0,
                'assessments' => $finished[ActivityType::AssessmentSubmitted->value] ?? 0,
                'conversations' => $talked['count'],
                'conversation_seconds' => $talked['seconds'],
            ],
            'details' => $isFull ? $this->details($user, $from->utc()) : null,
        ];
    }

    /** @return AnalyticsDetails */
    private function details(User $user, CarbonImmutable $since): array
    {
        return [
            'exercise_types' => $this->practice->scoresByType($user, $since),
            'grammar' => $this->practice->grammarScores($user, $since),
            'assessments' => $this->practice->assessments($user, $since),
            'skills' => $this->conversations->skills($user, $since),
            'vocabulary_boxes' => array_values($this->history->vocabularyBoxes($user)),
        ];
    }
}
