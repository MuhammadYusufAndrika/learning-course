import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { useDuration, useFormatDate, useT } from '@/lib/i18n';
import { assessmentTypes } from '@/lib/labels';
import { pricing } from '@/routes';
import { show as attemptRoute } from '@/routes/learn/assessment-attempts';
import { index, start } from '@/routes/learn/assessments';
import type { AssessmentResult, AssessmentSummary } from '@/types';

export default function AssessmentShow({
    assessment,
    results,
}: {
    assessment: AssessmentSummary;
    results: AssessmentResult[];
}) {
    const t = useT();
    const formatDate = useFormatDate();
    const duration = useDuration();
    const [processing, setProcessing] = useState(false);
    const isPlacement = assessment.type === 'placement';
    const left =
        assessment.max_attempts === null
            ? null
            : Math.max(0, assessment.max_attempts - assessment.attempts_used);
    const rules = [
        t(':count questions', { count: assessment.question_count }),
        t('You have :time. The timer keeps running if you leave the page.', {
            time: duration(assessment.time_limit_seconds),
        }),
        isPlacement
            ? t('The questions get harder. Leave out what you do not know.')
            : t('You pass with :percent%.', {
                  percent: assessment.passing_score,
              }),
        left !== null && t(':count attempts left', { count: left }),
    ].filter(Boolean);

    return (
        <div className="grid gap-8">
            <Head title={assessment.title} />
            <header>
                <Link
                    href={index()}
                    className="text-sm text-muted-foreground underline-offset-4 hover:underline"
                >
                    {t('Tests')}
                </Link>
                <h1 className="mt-1 text-2xl font-semibold tracking-tight">
                    {assessment.title}
                </h1>
                <p className="mt-1 text-muted-foreground">
                    {t(assessmentTypes[assessment.type] ?? '')}
                    {assessment.level && ` · ${assessment.level}`}
                </p>
                {assessment.description && (
                    <p className="mt-4 max-w-prose whitespace-pre-line">
                        {assessment.description}
                    </p>
                )}
            </header>
            <ul className="grid max-w-prose list-disc gap-1 pl-5">
                {rules.map((rule) => (
                    <li key={String(rule)}>{rule}</li>
                ))}
            </ul>
            {assessment.is_locked ? (
                <div className="flex flex-wrap items-center gap-4">
                    <p>{t('This test is part of a paid plan.')}</p>
                    <Button asChild>
                        <Link href={pricing()}>{t('See plans')}</Link>
                    </Button>
                </div>
            ) : (
                <Button
                    size="lg"
                    className="justify-self-start"
                    disabled={
                        processing ||
                        (left === 0 && !assessment.has_open_attempt)
                    }
                    onClick={() =>
                        router.post(
                            start(assessment.id),
                            {},
                            {
                                onStart: () => setProcessing(true),
                                onFinish: () => setProcessing(false),
                            },
                        )
                    }
                >
                    {assessment.has_open_attempt
                        ? t('Continue test')
                        : t('Start test')}
                </Button>
            )}
            {results.length > 0 && (
                <section>
                    <h2 className="mb-3 text-lg font-semibold">
                        {t('Earlier results')}
                    </h2>
                    <ul className="divide-y overflow-hidden rounded-lg border">
                        {results.map((result) => (
                            <li key={result.id}>
                                <Link
                                    href={attemptRoute(result.id)}
                                    className="flex justify-between gap-4 px-4 py-3 hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset"
                                >
                                    <span className="text-sm text-muted-foreground">
                                        {formatDate(result.submitted_at)}
                                    </span>
                                    <span className="font-medium tabular-nums">
                                        {result.recommended_level ??
                                            `${result.score_percent}% · ${result.is_passed ? t('Passed') : t('Not passed yet')}`}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}
