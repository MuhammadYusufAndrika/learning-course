import { Head, Link } from '@inertiajs/react';
import DayChart from '@/components/day-chart';
import ProgressTabs from '@/components/learn/progress-tabs';
import ScoreRows from '@/components/learn/score-rows';
import RangeNav from '@/components/range-nav';
import { Button } from '@/components/ui/button';
import { useDuration, useFormatDay, useNumber, useT } from '@/lib/i18n';
import { exerciseTypes, skills, vocabularyBoxes } from '@/lib/labels';
import { pricing } from '@/routes';
import { analytics } from '@/routes/learn';
import { show as attempt } from '@/routes/learn/assessment-attempts';
import { show as exercise } from '@/routes/learn/exercises';
import type { AnalyticsDetails, LearningAnalytics } from '@/types';

export default function Analytics({
    range,
    ranges,
    is_full: isFull,
    daily_goal_seconds: goal,
    days,
    totals,
    details,
}: LearningAnalytics) {
    const t = useT();
    const duration = useDuration();
    const number = useNumber();
    const facts: [string, string, string?][] = [
        ['Study time', duration(totals.seconds)],
        [
            'Days with activity',
            t(':count of :total', { count: totals.active_days, total: range }),
        ],
        ['Lessons finished', number(totals.lessons)],
        ['Exercises finished', number(totals.exercises)],
        ['Tests taken', number(totals.assessments)],
        [
            'Conversations with the AI tutor',
            number(totals.conversations),
            totals.conversations > 0
                ? duration(totals.conversation_seconds)
                : undefined,
        ],
    ];

    return (
        <div className="grid gap-10">
            <Head title={t('Analytics')} />
            <ProgressTabs active="analytics" />
            <div className="grid gap-6">
                {isFull ? (
                    <RangeNav
                        range={range}
                        ranges={ranges}
                        href={(days) => analytics({ query: { days } }).url}
                    />
                ) : (
                    <p className="text-sm text-muted-foreground">
                        {t('The last 7 days')}
                    </p>
                )}
                <dl className="grid grid-cols-2 gap-x-6 gap-y-6 lg:grid-cols-3">
                    {facts.map(([label, value, note]) => (
                        <div key={label}>
                            <dt className="text-sm text-muted-foreground">
                                {t(label)}
                            </dt>
                            <dd className="mt-1 text-2xl font-semibold">
                                {value}
                            </dd>
                            {note && (
                                <dd className="text-sm text-muted-foreground">
                                    {note}
                                </dd>
                            )}
                        </div>
                    ))}
                </dl>
            </div>
            <section>
                <h2 className="mb-5 text-lg font-semibold">
                    {t('Study time per day')}
                </h2>
                <DayChart
                    days={days.map((day) => ({
                        date: day.date,
                        value: day.seconds / 60,
                    }))}
                    format={(minutes) =>
                        t(':count min', { count: number(Math.round(minutes)) })
                    }
                    label={t('Study time')}
                    minimumTop={20}
                    target={{ value: goal / 60, label: t('Daily goal') }}
                />
            </section>
            {details ? <Details details={details} /> : <Upgrade />}
        </div>
    );
}

function Details({ details }: { details: AnalyticsDetails }) {
    const t = useT();
    const number = useNumber();
    const formatDay = useFormatDay();
    const times = (count: number) => t('(:count times)', { count });
    const mostWords = Math.max(1, ...details.vocabulary_boxes);

    return (
        <>
            <Section
                title="Grammar"
                note="Exercises with the lowest average come first. Open one to practice it again."
                empty="Do a grammar exercise to see what you should practice."
                isEmpty={details.grammar.length === 0}
            >
                <ScoreRows
                    rows={details.grammar.map((row) => ({
                        key: row.id,
                        label: row.title,
                        percent: row.percent,
                        value: `${row.percent}%`,
                        note: times(row.attempts),
                        href: exercise(row.id).url,
                    }))}
                />
            </Section>
            <Section
                title="Average score by kind of exercise"
                empty="No exercises in this period."
                isEmpty={details.exercise_types.length === 0}
            >
                <ScoreRows
                    rows={details.exercise_types.map((row) => ({
                        key: row.type,
                        label: t(exerciseTypes[row.type] ?? row.type),
                        percent: row.percent,
                        value: `${row.percent}%`,
                        note: times(row.attempts),
                    }))}
                />
            </Section>
            <Section
                title="Speaking with the AI tutor"
                note="Average scores out of 100."
                empty="Talk with the AI tutor to get scores here."
                isEmpty={Object.keys(details.skills).length === 0}
            >
                <ScoreRows
                    rows={Object.entries(details.skills).map(
                        ([skill, score]) => ({
                            key: skill,
                            label: t(skills[skill] ?? skill),
                            percent: score,
                            value: String(score),
                        }),
                    )}
                />
            </Section>
            <Section
                title="Vocabulary"
                note="Your review cards. A word moves down each time you know it on its review day."
                empty="Finish a lesson with vocabulary to get review cards."
                isEmpty={details.vocabulary_boxes.every((count) => count === 0)}
            >
                <ScoreRows
                    rows={details.vocabulary_boxes.map((count, i) => ({
                        key: String(i),
                        label: t(vocabularyBoxes[i]),
                        percent: Math.round((count / mostWords) * 100),
                        value: number(count),
                        note: t('words'),
                    }))}
                />
            </Section>
            <Section
                title="Tests"
                empty="No tests in this period."
                isEmpty={details.assessments.length === 0}
            >
                <ul className="divide-y rounded-lg border">
                    {details.assessments.map((row) => (
                        <li
                            key={row.id}
                            className="flex flex-wrap items-baseline justify-between gap-x-4 px-4 py-2.5 text-sm"
                        >
                            <Link
                                href={attempt(row.id)}
                                className="font-medium underline underline-offset-4"
                            >
                                {row.title}
                            </Link>
                            <span className="flex gap-4">
                                <span className="font-semibold tabular-nums">
                                    {row.score_percent}%
                                </span>
                                {row.is_passed !== null && (
                                    <span>
                                        {t(
                                            row.is_passed
                                                ? 'Passed'
                                                : 'Not passed',
                                        )}
                                    </span>
                                )}
                                {row.recommended_level && (
                                    <span>
                                        {t('Level :level', {
                                            level: row.recommended_level,
                                        })}
                                    </span>
                                )}
                                <span className="text-muted-foreground">
                                    {formatDay(row.submitted_at)}
                                </span>
                            </span>
                        </li>
                    ))}
                </ul>
            </Section>
        </>
    );
}

function Section({
    title,
    note,
    empty,
    isEmpty,
    children,
}: {
    title: string;
    note?: string;
    empty: string;
    isEmpty: boolean;
    children: React.ReactNode;
}) {
    const t = useT();

    return (
        <section>
            <h2 className="text-lg font-semibold">{t(title)}</h2>
            <p className="mb-4 text-sm text-muted-foreground">
                {isEmpty ? t(empty) : note && t(note)}
            </p>
            {!isEmpty && children}
        </section>
    );
}

function Upgrade() {
    const t = useT();

    return (
        <section className="grid gap-4 rounded-lg bg-accent p-6 text-accent-foreground">
            <div>
                <h2 className="text-lg font-semibold">
                    {t('See what to practice next')}
                </h2>
                <p className="mt-1 max-w-prose text-sm">
                    {t(
                        'Full analytics shows up to 90 days, your weakest grammar topics, scores for each kind of exercise and speaking skill, and how well you know your vocabulary.',
                    )}
                </p>
            </div>
            <Button className="w-fit" asChild>
                <Link href={pricing()}>{t('See plans')}</Link>
            </Button>
        </section>
    );
}
