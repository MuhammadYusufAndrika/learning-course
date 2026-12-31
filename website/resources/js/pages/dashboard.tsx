import { Head, Link, router, usePage } from '@inertiajs/react';
import { AudioLines, Flame, Layers } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import ArticleDemo from '@/components/article-demo';
import QuotaNote from '@/components/conversation/quota-note';
import ActivityList from '@/components/learn/activity-list';
import LessonRow from '@/components/learn/lesson-row';
import ProgressRing from '@/components/learn/progress-ring';
import XpBar from '@/components/learn/xp-bar';
import PageBand from '@/components/page-band';
import { Button } from '@/components/ui/button';
import { useDuration, useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index as billing } from '@/routes/billing';
import {
    index as learn,
    lesson as lessonRoute,
    progress,
} from '@/routes/learn';
import { show as attempt } from '@/routes/learn/assessment-attempts';
import { index as assessments } from '@/routes/learn/assessments';
import { index as conversation } from '@/routes/learn/conversation';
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
        <div className="grid gap-12">
            <Head title={t('Home')} />
            <PageBand
                title={t('Hallo, :name', { name: user.name })}
                mood={today >= 100 ? 'happy' : 'idle'}
                description={
                    next ? (
                        <>
                            {next.course_title}
                            <strong className="block font-display text-2xl">
                                {next.title}
                            </strong>
                        </>
                    ) : (
                        t('Choose a course to begin')
                    )
                }
                actions={
                    <Button size="lg" variant="ink" asChild>
                        <Link href={next ? lessonRoute(next.id) : learn()}>
                            {next ? t('Continue learning') : t('See courses')}
                        </Link>
                    </Button>
                }
            />

            {user.email_verified_at === null && (
                <div className="-mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-sky-soft px-5 py-4">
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

            <section className="grid items-center gap-x-12 gap-y-8 md:grid-cols-[auto_1fr]">
                <div className="flex items-center gap-5">
                    <ProgressRing percent={today} label={t('Daily goal')}>
                        <span className="font-display text-2xl font-extrabold tabular-nums">
                            {today}%
                        </span>
                    </ProgressRing>
                    <div>
                        <h2 className="text-xl font-bold">
                            {today >= 100
                                ? t('Today’s goal reached')
                                : t('Studied today')}
                        </h2>
                        <p className="text-muted-foreground">
                            {t(':time of :count min', {
                                time: duration(summary.seconds_today),
                                count: summary.daily_goal_minutes,
                            })}
                        </p>
                        <p
                            className={cn(
                                'mt-2 flex w-fit items-center gap-1.5 rounded-lg px-2.5 py-1 font-display font-bold',
                                summary.streak_days > 0
                                    ? 'bg-peach text-ink'
                                    : 'bg-muted text-muted-foreground',
                            )}
                        >
                            <Flame className="size-5" aria-hidden />
                            {summary.streak_days > 0
                                ? t(':count-day streak', {
                                      count: summary.streak_days,
                                  })
                                : t('Study today to start a streak')}
                        </p>
                    </div>
                </div>
                <div className="grid gap-3">
                    <XpBar rewards={rewards} />
                    <p className="flex flex-wrap gap-x-6 gap-y-1">
                        <Link
                            href={progress()}
                            className="font-semibold text-primary underline-offset-4 hover:underline"
                        >
                            {rewards.achievements_earned > 0
                                ? t('Achievements (:count)', {
                                      count: rewards.achievements_earned,
                                  })
                                : t('See achievements')}
                        </Link>
                        <span>
                            {t(':count lessons finished', {
                                count: summary.lessons_completed,
                            })}
                        </span>
                        {summary.current_level ? (
                            <span>
                                {t('Your level')}: {summary.current_level}
                            </span>
                        ) : (
                            <Link
                                href={assessments()}
                                className="font-semibold text-primary underline-offset-4 hover:underline"
                            >
                                {t('Find out with the Placement Test')}
                            </Link>
                        )}
                    </p>
                </div>
            </section>

            <section className="grid gap-5 lg:grid-cols-[1.35fr_1fr]">
                <ArticleDemo className="dark:border-transparent" />
                <div className="grid gap-5">
                    <Shortcut
                        tone="tone-coral"
                        icon={AudioLines}
                        title={t('Talk with an AI tutor')}
                        href={conversation()}
                        action={t('Start talking')}
                    >
                        <QuotaNote quota={quota} />
                        <Link
                            href={billing()}
                            className="underline underline-offset-4"
                        >
                            {t(':plan plan', { plan: subscription.plan.name })}
                        </Link>
                    </Shortcut>
                    <Shortcut
                        tone="tone-mint"
                        icon={Layers}
                        title={
                            vocabulary.due > 0
                                ? t(':count words are ready for review', {
                                      count: vocabulary.due,
                                  })
                                : t('No words to review today')
                        }
                        href={cards(
                            vocabulary.due > 0
                                ? undefined
                                : { query: { mode: 'practice' } },
                        )}
                        action={
                            vocabulary.due > 0
                                ? t('Review now')
                                : t('Random practice')
                        }
                    >
                        <p>{t('A few cards a day keep the words with you.')}</p>
                    </Shortcut>
                </div>
            </section>

            <div className="grid gap-12 lg:grid-cols-[1.35fr_1fr]">
                {recommended.length > 0 && (
                    <section className="tone-sky">
                        <h2 className="mb-4 text-2xl font-extrabold tracking-tight">
                            {next
                                ? t('After that')
                                : t('Good lessons to start with')}
                        </h2>
                        <ul className="grid gap-4">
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
                <section className="tone-lilac">
                    <h2 className="mb-4 text-2xl font-extrabold tracking-tight">
                        {t('Recent activity')}
                    </h2>
                    <ActivityList activities={activities} />
                    {latest && (
                        <p className="mt-5">
                            {t('Latest test')}:{' '}
                            <Link
                                href={attempt(latest.id)}
                                className="font-semibold text-primary underline-offset-4 hover:underline"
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

/** Bidang berwarna menuju satu kegiatan. */
function Shortcut({
    tone,
    icon: Icon,
    title,
    href,
    action,
    children,
}: {
    tone: string;
    icon: LucideIcon;
    title: string;
    href: React.ComponentProps<typeof Link>['href'];
    action: string;
    children: React.ReactNode;
}) {
    return (
        <div
            className={cn(
                tone,
                'flex flex-col items-start justify-between gap-5 rounded-[2rem] bg-tone p-6 text-ink',
            )}
        >
            <div>
                <Icon className="mb-3 size-8" aria-hidden />
                <h2 className="text-2xl leading-tight font-extrabold tracking-tight">
                    {title}
                </h2>
                <div className="mt-1.5">{children}</div>
            </div>
            <Button variant="paper" asChild>
                <Link href={href}>{action}</Link>
            </Button>
        </div>
    );
}
