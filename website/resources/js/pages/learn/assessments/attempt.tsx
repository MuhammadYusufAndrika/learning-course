import { Head, Link, router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import ProgressBar from '@/components/learn/progress-bar';
import { Note } from '@/components/learn/rich-text';
import LetterRain from '@/components/letter-rain';
import PageBand from '@/components/page-band';
import AnswerList from '@/components/practice/answer-list';
import QuestionStepper from '@/components/practice/question-stepper';
import { Button } from '@/components/ui/button';
import { useAutosave } from '@/hooks/use-autosave';
import { useCountdown } from '@/hooks/use-countdown';
import { useFreshProps } from '@/hooks/use-fresh-props';
import { clock, useT } from '@/lib/i18n';
import { levelTone } from '@/lib/tones';
import { cn } from '@/lib/utils';
import { index as learn, level as levelRoute } from '@/routes/learn';
import { submit } from '@/routes/learn/assessment-attempts';
import { show } from '@/routes/learn/assessments';
import type { AssessmentAttempt } from '@/types';

export default function AssessmentAttemptPage({
    attempt,
    isPlacement,
}: {
    attempt: AssessmentAttempt;
    isPlacement: boolean;
}) {
    const isFresh = useFreshProps(['attempt']);

    return (
        <div className="mx-auto grid max-w-4xl gap-10">
            <Head title={attempt.assessment.title} />
            {attempt.status === 'in_progress' ? (
                isFresh && <Questions attempt={attempt} />
            ) : (
                <Result attempt={attempt} isPlacement={isPlacement} />
            )}
        </div>
    );
}

function Questions({ attempt }: { attempt: AssessmentAttempt }) {
    const t = useT();
    const { answers, setAnswer, state } = useAutosave(
        attempt.id,
        attempt.questions,
    );
    const [processing, setProcessing] = useState(false);
    const sent = useRef(false);

    const send = () => {
        if (sent.current) {
            return;
        }

        sent.current = true;
        router.post(
            submit(attempt.id),
            { answers },
            {
                onStart: () => setProcessing(true),
                onFinish: () => {
                    sent.current = false;
                    setProcessing(false);
                },
            },
        );
    };
    const left = useCountdown(attempt.remaining_seconds, send);

    return (
        <>
            <div className="sticky top-0 z-10 bg-background pt-6">
                <div className="mx-auto flex max-w-2xl flex-wrap items-center justify-between gap-x-6 gap-y-2 pb-3">
                    <h1 className="text-xl font-bold">
                        {attempt.assessment.title}
                    </h1>
                    <div className="flex items-center gap-4">
                        <p
                            role="status"
                            className={cn(
                                'text-sm text-muted-foreground',
                                state === 'failed' && 'font-semibold text-die',
                            )}
                        >
                            {state === 'failed'
                                ? t('Not saved yet. Trying again.')
                                : state === 'saving'
                                  ? t('Saving')
                                  : t('Answers saved')}
                        </p>
                        <p
                            role="timer"
                            aria-label={t('Time left')}
                            className={cn(
                                'rounded-xl bg-tone px-3 py-1.5 font-display text-xl font-extrabold text-ink tabular-nums',
                                left <= 60 && 'tone-coral',
                            )}
                        >
                            {clock(left)}
                        </p>
                    </div>
                </div>
            </div>
            <QuestionStepper
                questions={attempt.questions}
                answers={answers}
                processing={processing}
                submitLabel={t('Finish test')}
                onAnswer={setAnswer}
                onSubmit={send}
            />
        </>
    );
}

function Result({
    attempt,
    isPlacement,
}: {
    attempt: AssessmentAttempt;
    isPlacement: boolean;
}) {
    const t = useT();

    return (
        <>
            {isPlacement ? (
                <Placement attempt={attempt} />
            ) : (
                <>
                    {attempt.is_passed && <LetterRain />}
                    <PageBand
                        className={attempt.is_passed ? 'tone-mint' : 'tone-sun'}
                        mood={attempt.is_passed ? 'happy' : 'think'}
                        back={{
                            href: show(attempt.assessment.id),
                            label: attempt.assessment.title,
                        }}
                        title={
                            attempt.is_passed
                                ? t('You passed!')
                                : t('Not passed yet. You need :percent%.', {
                                      percent: attempt.assessment.passing_score,
                                  })
                        }
                        description={
                            <p className="font-display text-7xl leading-none font-extrabold tracking-tight">
                                <span className="sr-only">
                                    {t('Your score')}:{' '}
                                </span>
                                {attempt.score_percent}%
                            </p>
                        }
                        actions={
                            <Button size="lg" variant="ink" asChild>
                                <Link href={show(attempt.assessment.id)}>
                                    {t('Back to the test page')}
                                </Link>
                            </Button>
                        }
                    />
                </>
            )}
            {attempt.status === 'expired' && (
                <div className="mx-auto w-full max-w-2xl">
                    <Note>
                        {t(
                            'The time ran out. Only the answers saved before that were counted.',
                        )}
                    </Note>
                </div>
            )}
            <AnswerList questions={attempt.questions} />
        </>
    );
}

function Placement({ attempt }: { attempt: AssessmentAttempt }) {
    const t = useT();
    const level = attempt.recommended_level;

    return (
        <>
            <LetterRain />
            <PageBand
                className={levelTone(level)}
                mood="happy"
                title={t('Suggested level')}
                description={
                    <>
                        <p className="font-display text-8xl leading-none font-extrabold tracking-tighter text-ink">
                            {level}
                        </p>
                        <p className="mt-4 text-base">
                            {t(
                                'This is an estimate to help you begin, not an official certificate. It does not test speaking or listening.',
                            )}
                        </p>
                    </>
                }
                actions={
                    <Button
                        size="lg"
                        variant="ink"
                        onClick={() =>
                            router.put(
                                levelRoute(),
                                { level },
                                { onSuccess: () => router.visit(learn()) },
                            )
                        }
                    >
                        {t('Learn at level :level', { level: level ?? '' })}
                    </Button>
                }
            />
            <section className="mx-auto w-full max-w-2xl">
                <h2 className="mb-5 text-2xl font-extrabold tracking-tight">
                    {t('Score per level')}
                </h2>
                <dl className="grid gap-4">
                    {Object.entries(attempt.level_scores ?? {}).map(
                        ([code, percent]) => (
                            <div
                                key={code}
                                className={cn(
                                    levelTone(code),
                                    'grid grid-cols-[3.5rem_1fr_3rem] items-center gap-3',
                                )}
                            >
                                <dt className="rounded-lg bg-tone py-1 text-center font-display text-lg font-bold text-ink">
                                    {code}
                                </dt>
                                <dd className="contents">
                                    <ProgressBar
                                        percent={percent}
                                        label={code}
                                    />
                                    <span className="text-right font-semibold tabular-nums">
                                        {percent}%
                                    </span>
                                </dd>
                            </div>
                        ),
                    )}
                </dl>
            </section>
        </>
    );
}
