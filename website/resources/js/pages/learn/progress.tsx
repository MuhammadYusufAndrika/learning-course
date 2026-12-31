import { Head, Link } from '@inertiajs/react';
import AchievementList from '@/components/learn/achievement-list';
import ActivityList from '@/components/learn/activity-list';
import ProgressBar from '@/components/learn/progress-bar';
import ProgressTabs from '@/components/learn/progress-tabs';
import XpBar from '@/components/learn/xp-bar';
import { useDuration, useT } from '@/lib/i18n';
import { course as courseRoute } from '@/routes/learn';
import type {
    Achievement,
    Activity,
    AssessmentResult,
    Course,
    Rewards,
    StudySummary,
    VocabularyStats,
} from '@/types';

type Props = {
    summary: StudySummary;
    practice: {
        exercises_completed: number;
        average_exercise_percent: number | null;
        assessments_passed: number;
        latest_assessment: AssessmentResult | null;
    };
    vocabulary: VocabularyStats;
    rewards: Rewards;
    achievements: Achievement[];
    courses: Course[];
    activities: Activity[];
};

export default function Progress({
    summary,
    practice,
    vocabulary,
    rewards,
    achievements,
    courses,
    activities,
}: Props) {
    const t = useT();
    const duration = useDuration();
    const facts: [string, string | number][] = [
        ['Total study time', duration(summary.seconds_total)],
        ['Days in a row', summary.streak_days],
        ['Longest streak', rewards.longest_streak_days],
        ['Lessons finished', summary.lessons_completed],
        ['Exercises finished', practice.exercises_completed],
        [
            'Average exercise score',
            practice.average_exercise_percent === null
                ? '-'
                : `${practice.average_exercise_percent}%`,
        ],
        ['Tests passed', practice.assessments_passed],
        ['Words you know well', vocabulary.mastered],
    ];

    return (
        <div className="grid gap-10">
            <Head title={t('Progress')} />
            <ProgressTabs active="progress" />
            <dl className="grid grid-cols-2 gap-x-6 gap-y-6 lg:grid-cols-4">
                {facts.map(([label, value]) => (
                    <div key={label}>
                        <dt className="text-sm text-muted-foreground">
                            {t(label)}
                        </dt>
                        <dd className="mt-1 text-2xl font-semibold">{value}</dd>
                    </div>
                ))}
            </dl>
            <section>
                <XpBar rewards={rewards} className="mb-8 max-w-xl" />
                <h2 className="mb-5 text-lg font-semibold">
                    {t('Achievements')}
                </h2>
                <AchievementList achievements={achievements} />
            </section>
            <section>
                <h2 className="mb-3 text-lg font-semibold">{t('Courses')}</h2>
                {courses.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('You have not started a course yet.')}
                    </p>
                ) : (
                    <ul className="divide-y overflow-hidden rounded-lg border">
                        {courses.map((course) => (
                            <li key={course.id}>
                                <Link
                                    href={courseRoute(course.id)}
                                    className="grid gap-2 px-4 py-3 hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset sm:grid-cols-[1fr_16rem_auto] sm:items-center sm:gap-6"
                                >
                                    <span className="font-medium">
                                        {course.title}
                                    </span>
                                    <ProgressBar
                                        percent={course.progress?.percent ?? 0}
                                        label={t('Progress')}
                                    />
                                    <span className="text-sm tabular-nums">
                                        {t(':completed of :total lessons', {
                                            completed:
                                                course.progress?.completed ?? 0,
                                            total: course.progress?.total ?? 0,
                                        })}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
            <section>
                <h2 className="mb-3 text-lg font-semibold">
                    {t('Recent activity')}
                </h2>
                <ActivityList activities={activities} />
            </section>
        </div>
    );
}
