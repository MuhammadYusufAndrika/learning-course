import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import LetterRain from '@/components/letter-rain';
import PageBand from '@/components/page-band';
import AnswerList from '@/components/practice/answer-list';
import QuestionStepper from '@/components/practice/question-stepper';
import { Button } from '@/components/ui/button';
import { useDraftAnswers } from '@/hooks/use-draft-answers';
import { useFreshProps } from '@/hooks/use-fresh-props';
import { useT } from '@/lib/i18n';
import { lesson as lessonRoute } from '@/routes/learn';
import { submit } from '@/routes/learn/exercise-attempts';
import { show } from '@/routes/learn/exercises';
import type { ExerciseAttempt } from '@/types';

export default function ExerciseAttemptPage({
    attempt,
}: {
    attempt: ExerciseAttempt;
}) {
    const isFresh = useFreshProps(['attempt']);

    return (
        <div className="mx-auto grid max-w-4xl gap-10">
            <Head title={attempt.exercise.title} />
            {attempt.status === 'submitted' ? (
                <Result attempt={attempt} />
            ) : (
                <>
                    <div className="mx-auto w-full max-w-2xl pt-6">
                        <h1 className="text-xl font-bold">
                            {attempt.exercise.title}
                        </h1>
                        {attempt.exercise.instruction && (
                            <p className="mt-1 whitespace-pre-line text-muted-foreground">
                                {attempt.exercise.instruction}
                            </p>
                        )}
                    </div>
                    {isFresh && <Questions attempt={attempt} />}
                </>
            )}
        </div>
    );
}

function Questions({ attempt }: { attempt: ExerciseAttempt }) {
    const t = useT();
    const { answers, setAnswer, clear } = useDraftAnswers(attempt.id);
    const [processing, setProcessing] = useState(false);

    return (
        <QuestionStepper
            questions={attempt.questions}
            answers={answers}
            processing={processing}
            submitLabel={t('Check answers')}
            onAnswer={setAnswer}
            onSubmit={() =>
                router.post(
                    submit(attempt.id),
                    { answers },
                    {
                        onStart: () => setProcessing(true),
                        onFinish: () => setProcessing(false),
                        onSuccess: clear,
                    },
                )
            }
        />
    );
}

function Result({ attempt }: { attempt: ExerciseAttempt }) {
    const t = useT();
    const { score_percent: score } = attempt;
    const isGood = score !== null && score >= 80;

    return (
        <>
            {isGood && <LetterRain />}
            <PageBand
                className={
                    score === null
                        ? undefined
                        : isGood
                          ? 'tone-mint'
                          : 'tone-sun'
                }
                mood={score === null ? 'think' : isGood ? 'happy' : 'idle'}
                back={{
                    href: show(attempt.exercise.id),
                    label: attempt.exercise.title,
                }}
                title={
                    score === null
                        ? t('Your answers are in')
                        : score === 100
                          ? t('Everything correct!')
                          : isGood
                            ? t('Well done!')
                            : t('Good try. Look at the notes below.')
                }
                description={
                    <>
                        {score !== null && (
                            <p className="font-display text-7xl leading-none font-extrabold tracking-tight">
                                <span className="sr-only">
                                    {t('Your score')}:{' '}
                                </span>
                                {score}%
                            </p>
                        )}
                        {attempt.pending_count > 0 && (
                            <p className="mt-2">
                                {t(':count answers are waiting to be checked', {
                                    count: attempt.pending_count,
                                })}
                            </p>
                        )}
                    </>
                }
                actions={
                    <>
                        {attempt.lesson && (
                            <Button size="lg" variant="ink" asChild>
                                <Link href={lessonRoute(attempt.lesson.id)}>
                                    {t('Back to the lesson')}
                                </Link>
                            </Button>
                        )}
                        <Button size="lg" variant="paper" asChild>
                            <Link href={show(attempt.exercise.id)}>
                                {t('Try again')}
                            </Link>
                        </Button>
                    </>
                }
            />
            <AnswerList questions={attempt.questions} />
        </>
    );
}
