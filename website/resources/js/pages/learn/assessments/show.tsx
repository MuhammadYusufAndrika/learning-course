import { Head, Link, router } from '@inertiajs/react';
import { ListChecks, RotateCcw, Target, Timer } from 'lucide-react';
import { useState } from 'react';
import PageBand from '@/components/page-band';
import ResultList from '@/components/practice/result-list';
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
        {
            icon: ListChecks,
            text: [
                t(assessmentTypes[assessment.type] ?? ''),
                assessment.level,
                t(':count questions', { count: assessment.question_count }),
            ]
                .filter(Boolean)
                .join(' · '),
        },
        {
            icon: Timer,
            text: t(
                'You have :time. The timer keeps running if you leave the page.',
                { time: duration(assessment.time_limit_seconds) },
            ),
        },
        {
            icon: Target,
            text: isPlacement
                ? t('The questions get harder. Leave out what you do not know.')
                : t('You pass with :percent%.', {
                      percent: assessment.passing_score,
                  }),
        },
        ...(left === null
            ? []
            : [
                  {
                      icon: RotateCcw,
                      text: t(':count attempts left', { count: left }),
                  },
              ]),
    ];

    return (
        <div className="mx-auto grid max-w-4xl gap-12">
            <Head title={assessment.title} />
            <PageBand
                back={{ href: index(), label: t('Tests') }}
                title={assessment.title}
                description={assessment.description}
                mood="idle"
                actions={
                    assessment.is_locked ? (
                        <>
                            <p>{t('This test is part of a paid plan.')}</p>
                            <Button variant="ink" asChild>
                                <Link href={pricing()}>{t('See plans')}</Link>
                            </Button>
                        </>
                    ) : (
                        <Button
                            size="lg"
                            variant="ink"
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
                    )
                }
            />
            <section>
                <h2 className="mb-4 text-2xl font-extrabold tracking-tight">
                    {t('Before you start')}
                </h2>
                <ul className="grid max-w-prose gap-3 text-lg">
                    {rules.map(({ icon: Icon, text }) => (
                        <li key={text} className="flex items-center gap-3">
                            <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-tone text-ink">
                                <Icon className="size-5" aria-hidden />
                            </span>
                            {text}
                        </li>
                    ))}
                </ul>
            </section>
            {results.length > 0 && (
                <ResultList
                    items={results.map((result) => ({
                        id: result.id,
                        href: attemptRoute(result.id),
                        title: formatDate(result.submitted_at),
                        score:
                            result.recommended_level ??
                            `${result.score_percent}% · ${result.is_passed ? t('Passed') : t('Not passed yet')}`,
                    }))}
                />
            )}
        </div>
    );
}
