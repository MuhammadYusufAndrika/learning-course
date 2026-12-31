import { Head, Link, router, usePage } from '@inertiajs/react';
import { Flame } from 'lucide-react';
import ActivityList from '@/components/learn/activity-list';
import LessonRow from '@/components/learn/lesson-row';
import QuotaNote from '@/components/conversation/quota-note';
import ProgressBar from '@/components/learn/progress-bar';
import XpBar from '@/components/learn/xp-bar';
import { Button } from '@/components/ui/button';
import { useDuration, useT } from '@/lib/i18n';
import { index as billing } from '@/routes/billing';
import { index as conversation } from '@/routes/learn/conversation';
import {
    index as learn,
    lesson as lessonRoute,
    progress,
} from '@/routes/learn';
import { show as attempt } from '@/routes/learn/assessment-attempts';
import { index as assessments } from '@/routes/learn/assessments';
import { cards } from '@/routes/learn/vocabulary';
import { send } from '@/routes/verification';
import type {
    Activity,
    AssessmentResult,
    LessonSummary,
    QuotaSummary,
    Rewards,
    StudySummary,
    SubscriptionOverview,
    VocabularyStats,
} from '@/types';

type Props = {
    summary: StudySummary;
    next_lesson: LessonSummary | null;
    recommended_lessons: LessonSummary[];
    latest_assessment: AssessmentResult | null;
    vocabulary: VocabularyStats;
    activities: Activity[];
    rewards: Rewards;
    subscription: SubscriptionOverview;
    ai_quota: QuotaSummary;
};

export default function Dashboard({
    summary,
    next_lesson: next,
    recommended_lessons: recommended,
    latest_assessment: latest,
    vocabulary,
    activities,
    rewards,
    subscription,
    ai_quota: quota,
}: Props) {
    const t = useT();
    const duration = useDuration();
    const { user } = usePage().props.auth;
    const goal = summary.daily_goal_minutes * 60;
    const today = Math.min(
        100,
        Math.floor((summary.seconds_today / goal) * 100),
    );

    return (
        <div className="grid gap-10">
            <Head title={t('Home')} />
            {user.email_verified_at === null && (
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-accent px-4 py-3 text-sm">
                    <p>
                        {t(
                            'Please confirm your email address, so you can recover your account.',
                        )}
                    </p>
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() =>
                            router.post(send(), {}, { preserveScroll: true })
                        }
                    >
                        {t('Send the email again')}
                    </Button>
                </div>
            )}

            <section>
                <h1 className="text-2xl font-semibold tracking-tight">
                    {t('Hallo, :name', { name: user.name })}
                </h1>
                <div className="mt-4 flex flex-wrap items-end justify-between gap-6 rounded-2xl bg-primary p-6 text-primary-foreground">
                    <div className="min-w-0">
                        <p className="text-sm opacity-90">
                            {next
                                ? next.course_title
                                : t('No lesson in progress')}
                        </p>
                        <p className="mt-1 text-2xl font-semibold">
                            {next ? next.title : t('Choose a course to begin')}
                        </p>
                    </div>
                    <Button size="lg" variant="secondary" asChild>
                        <Link href={next ? lessonRoute(next.id) : learn()}>
                            {next ? t('Continue learning') : t('See courses')}
                        </Link>
                    </Button>
                </div>
            </section>

            <dl className="grid grid-cols-2 gap-x-6 gap-y-8 lg:grid-cols-4">
                <div>
                    <dt className="text-sm text-muted-foreground">
                        {t('Studied today')}
                    </dt>
                    <dd className="mt-1">
                        <span className="text-xl font-semibold">
                            {duration(summary.seconds_today)}
                        </span>
                        <ProgressBar
                            percent={today}
                            label={t('Daily goal')}
                            className="mt-2"
                        />
                        <span className="mt-1 block text-sm text-muted-foreground">
                            {t('Goal: :count min', {
                                count: summary.daily_goal_minutes,
                            })}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt className="text-sm text-muted-foreground">
                        {t('Days in a row')}
                    </dt>
                    <dd className="mt-1 flex items-center gap-2 text-xl font-semibold">
                        {summary.streak_days}
                        {summary.streak_days > 0 && (
                            <Flame className="size-5 text-die" aria-hidden />
                        )}
                    </dd>
                </div>
                <div>
                    <dt className="text-sm text-muted-foreground">
                        {t('Lessons finished')}
                    </dt>
                    <dd className="mt-1 text-xl font-semibold">
                        {summary.lessons_completed}
                    </dd>
                </div>
                <div>
                    <dt className="text-sm text-muted-foreground">
                        {t('Your level')}
                    </dt>
                    <dd className="mt-1 text-xl font-semibold">
                        {summary.current_level ?? (
                            <Link
                                href={assessments()}
                                className="text-base font-medium text-primary underline underline-offset-4"
                            >
                                {t('Find out with the Placement Test')}
                            </Link>
                        )}
                    </dd>
                </div>
            </dl>

            <section className="grid gap-4 rounded-lg border px-4 py-4 sm:grid-cols-[1fr_auto] sm:items-center sm:gap-8">
                <XpBar rewards={rewards} />
                <Button variant="outline" className="w-fit" asChild>
                    <Link href={progress()}>
                        {rewards.achievements_earned > 0
                            ? t('Achievements (:count)', {
                                  count: rewards.achievements_earned,
                              })
                            : t('See achievements')}
                    </Link>
                </Button>
            </section>

            <section className="flex flex-wrap items-center justify-between gap-4 rounded-lg border px-4 py-4">
                <div>
                    <h2 className="font-medium">{t('AI Tutor')}</h2>
                    <div className="mt-0.5 text-sm">
                        <QuotaNote quota={quota} />
                        <Link
                            href={billing()}
                            className="text-muted-foreground underline underline-offset-4"
                        >
                            {t(':plan plan', { plan: subscription.plan.name })}
                        </Link>
                    </div>
                </div>
                <Button variant="outline" asChild>
                    <Link href={conversation()}>
                        {t('Talk with an AI tutor')}
                    </Link>
                </Button>
            </section>

            {vocabulary.due > 0 && (
                <section className="flex flex-wrap items-center justify-between gap-4 rounded-lg border px-4 py-4">
                    <p>
                        {t(':count words are ready for review', {
                            count: vocabulary.due,
                        })}
                    </p>
                    <Button variant="outline" asChild>
                        <Link href={cards()}>{t('Review now')}</Link>
                    </Button>
                </section>
            )}

            <div className="grid gap-10 lg:grid-cols-2">
                {recommended.length > 0 && (
                    <section>
                        <h2 className="mb-3 text-lg font-semibold">
                            {next
                                ? t('After that')
                                : t('Good lessons to start with')}
                        </h2>
                        <ul className="divide-y overflow-hidden rounded-lg border">
                            {recommended.map((lesson, i) => (
                                <li key={lesson.id}>
                                    <LessonRow
                                        lesson={lesson}
                                        number={i + 1}
                                        showCourse
                                    />
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
                <section>
                    <h2 className="mb-3 text-lg font-semibold">
                        {t('Recent activity')}
                    </h2>
                    <ActivityList activities={activities} />
                    {latest && (
                        <p className="mt-3 text-sm">
                            {t('Latest test')}:{' '}
                            <Link
                                href={attempt(latest.id)}
                                className="font-medium underline underline-offset-4"
                            >
                                {latest.title}
                            </Link>{' '}
                            ({latest.score_percent}%)
                        </p>
                    )}
                </section>
            </div>
        </div>
    );
}
