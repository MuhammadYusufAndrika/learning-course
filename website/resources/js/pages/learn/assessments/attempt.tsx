import { Head, Link, router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import ProgressBar from '@/components/learn/progress-bar';
import QuestionCard from '@/components/practice/question-card';
import { isAnswered } from '@/components/practice/question-input';
import SubmitBar from '@/components/practice/submit-bar';
import { Button } from '@/components/ui/button';
import { useAutosave } from '@/hooks/use-autosave';
import { useCountdown } from '@/hooks/use-countdown';
import { useFreshProps } from '@/hooks/use-fresh-props';
import { clock, useT } from '@/lib/i18n';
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
        <div className="grid gap-8">
            <Head title={attempt.assessment.title} />
            <h1 className="text-2xl font-semibold tracking-tight">
                {attempt.assessment.title}
            </h1>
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
            <div className="sticky top-0 z-10 -mx-4 flex items-center justify-between gap-4 border-b bg-background px-4 py-3">
                <p
                    role="timer"
                    aria-label={t('Time left')}
                    className={cn(
                        'text-xl font-semibold tabular-nums',
                        left <= 60 && 'text-die',
                    )}
                >
                    {clock(left)}
                </p>
                <p
                    role="status"
                    className={cn(
                        'text-sm text-muted-foreground',
                        state === 'failed' && 'text-die',
                    )}
                >
                    {state === 'failed'
                        ? t('Not saved yet. Trying again.')
                        : state === 'saving'
                          ? t('Saving')
                          : t('Answers saved')}
                </p>
            </div>
            <ol className="grid gap-12">
                {attempt.questions.map((question, i) => (
                    <QuestionCard
                        key={question.id}
                        question={question}
                        number={i + 1}
                        answer={answers[question.id] ?? {}}
                        onChange={(answer) => setAnswer(question.id, answer)}
                    />
                ))}
            </ol>
            <SubmitBar
                answered={
                    attempt.questions.filter((question) =>
                        isAnswered(question, answers[question.id]),
                    ).length
                }
                total={attempt.questions.length}
                processing={processing}
                label={t('Finish test')}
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
            {attempt.status === 'expired' && (
                <p className="rounded-lg bg-accent px-4 py-3 text-sm">
                    {t(
                        'The time ran out. Only the answers saved before that were counted.',
                    )}
                </p>
            )}
            {isPlacement ? (
                <Placement attempt={attempt} />
            ) : (
                <section className="flex flex-wrap items-center justify-between gap-6 rounded-2xl bg-accent p-6 text-accent-foreground">
                    <div>
                        <p className="text-sm">
                            {attempt.is_passed
                                ? t('Passed')
                                : t('Not passed yet. You need :percent%.', {
                                      percent: attempt.assessment.passing_score,
                                  })}
                        </p>
                        <p className="text-4xl font-semibold">
                            {attempt.score_percent}%
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={show(attempt.assessment.id)}>
                            {t('Back to the test page')}
                        </Link>
                    </Button>
                </section>
            )}
            <section>
                <h2 className="mb-6 text-lg font-semibold">
                    {t('Your answers')}
                </h2>
                <ol className="grid gap-12">
                    {attempt.questions.map((question, i) => (
                        <QuestionCard
                            key={question.id}
                            question={question}
                            number={i + 1}
                            answer={question.answer}
                        />
                    ))}
                </ol>
            </section>
        </>
    );
}

function Placement({ attempt }: { attempt: AssessmentAttempt }) {
    const t = useT();
    const level = attempt.recommended_level;

    return (
        <section className="grid gap-6 rounded-2xl bg-accent p-6 text-accent-foreground md:grid-cols-2">
            <div>
                <p className="text-sm">{t('Suggested level')}</p>
                <p className="text-5xl font-semibold">{level}</p>
                <p className="mt-3 max-w-prose text-sm">
                    {t(
                        'This is an estimate to help you begin, not an official certificate. It does not test speaking or listening.',
                    )}
                </p>
                <Button
                    className="mt-5"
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
            </div>
            <dl className="grid content-start gap-3">
                {Object.entries(attempt.level_scores ?? {}).map(
                    ([code, percent]) => (
                        <div
                            key={code}
                            className="grid grid-cols-[2.5rem_1fr_3rem] items-center gap-3"
                        >
                            <dt className="font-medium">{code}</dt>
                            <dd className="contents">
                                <ProgressBar
                                    percent={percent}
                                    label={code}
                                    className="bg-background"
                                />
                                <span className="text-right text-sm tabular-nums">
                                    {percent}%
                                </span>
                            </dd>
                        </div>
                    ),
                )}
            </dl>
        </section>
    );
}
