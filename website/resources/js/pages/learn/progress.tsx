import { Head, Link } from '@inertiajs/react';
import AchievementList from '@/components/learn/achievement-list';
import ActivityList from '@/components/learn/activity-list';
import FactList from '@/components/learn/fact-list';
import ProgressBar from '@/components/learn/progress-bar';
import ProgressTabs from '@/components/learn/progress-tabs';
import XpBar from '@/components/learn/xp-bar';
import { useDuration, useT } from '@/lib/i18n';
import { levelTone } from '@/lib/tones';
import { course as courseRoute, index as learn } from '@/routes/learn';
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
    const facts = [
        { label: 'Total study time', value: duration(summary.seconds_total) },
        { label: 'Days in a row', value: summary.streak_days },
        { label: 'Longest streak', value: rewards.longest_streak_days },
        { label: 'Lessons finished', value: summary.lessons_completed },
        { label: 'Exercises finished', value: practice.exercises_completed },
        {
            label: 'Average exercise score',
            value:
                practice.average_exercise_percent === null
                    ? '-'
                    : `${practice.average_exercise_percent}%`,
        },
        { label: 'Tests passed', value: practice.assessments_passed },
        { label: 'Words you know well', value: vocabulary.mastered },
    ];

    return (
        <div className="grid gap-12">
            <Head title={t('Progress')} />
            <ProgressTabs active="progress" />
            <XpBar rewards={rewards} className="max-w-2xl" />
            <FactList facts={facts} />
            <section>
                <h2 className="mb-5 text-2xl font-extrabold tracking-tight">
                    {t('Achievements')}
                </h2>
                <AchievementList achievements={achievements} />
            </section>
            <section>
                <h2 className="mb-5 text-2xl font-extrabold tracking-tight">
                    {t('Courses')}
                </h2>
                {courses.length === 0 ? (
                    <p className="text-lg text-muted-foreground">
                        {t('You have not started a course yet.')}{' '}
                        <Link
                            href={learn()}
                            className="font-semibold text-primary underline-offset-4 hover:underline"
                        >
                            {t('See courses')}
                        </Link>
                    </p>
                ) : (
                    <ul className="grid gap-4">
                        {courses.map((course) => (
                            <li
                                key={course.id}
                                className={levelTone(course.level)}
                            >
                                <Link
                                    href={courseRoute(course.id)}
                                    className="grid press gap-2 rounded-2xl border-2 bg-card px-5 py-4 hover:border-tone-strong hover:[--edge:var(--tone-strong)] focus-visible:ring-3 focus-visible:ring-ring focus-visible:outline-none sm:grid-cols-[1fr_16rem_auto] sm:items-center sm:gap-6"
                                >
                                    <span className="font-display text-lg font-semibold">
                                        {course.title}
                                    </span>
                                    <ProgressBar
                                        percent={course.progress?.percent ?? 0}
                                        label={t('Progress')}
                                    />
                                    <span className="tabular-nums">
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
            <section className="tone-lilac">
                <h2 className="mb-5 text-2xl font-extrabold tracking-tight">
                    {t('Recent activity')}
                </h2>
                <ActivityList activities={activities} />
            </section>
        </div>
    );
}
