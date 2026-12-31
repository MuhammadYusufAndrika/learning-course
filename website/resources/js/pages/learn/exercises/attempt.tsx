import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import QuestionCard from '@/components/practice/question-card';
import { isAnswered } from '@/components/practice/question-input';
import SubmitBar from '@/components/practice/submit-bar';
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
    const { exercise } = attempt;
    const isFresh = useFreshProps(['attempt']);

    return (
        <div className="grid gap-8">
            <Head title={exercise.title} />
            <header>
                <h1 className="text-2xl font-semibold tracking-tight">
                    {exercise.title}
                </h1>
                {exercise.instruction && (
                    <p className="mt-2 max-w-prose whitespace-pre-line text-muted-foreground">
                        {exercise.instruction}
                    </p>
                )}
            </header>
            {attempt.status === 'submitted' ? (
                <Result attempt={attempt} />
            ) : (
                isFresh && <Questions attempt={attempt} />
            )}
        </div>
    );
}

function Questions({ attempt }: { attempt: ExerciseAttempt }) {
    const t = useT();
    const { answers, setAnswer, clear } = useDraftAnswers(attempt.id);
    const [processing, setProcessing] = useState(false);

    return (
        <>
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
                label={t('Check answers')}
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
        </>
    );
}

function Result({ attempt }: { attempt: ExerciseAttempt }) {
    const t = useT();

    return (
        <>
            <section
                aria-live="polite"
                className="flex flex-wrap items-center justify-between gap-6 rounded-2xl bg-accent p-6 text-accent-foreground"
            >
                <div>
                    <p className="text-sm">{t('Your score')}</p>
                    <p className="text-4xl font-semibold">
                        {attempt.score_percent === null
                            ? '-'
                            : `${attempt.score_percent}%`}
                    </p>
                    {attempt.pending_count > 0 && (
                        <p className="mt-1 text-sm">
                            {t(':count answers are waiting to be checked', {
                                count: attempt.pending_count,
                            })}
                        </p>
                    )}
                </div>
                <div className="flex flex-wrap gap-2">
                    {attempt.lesson && (
                        <Button asChild>
                            <Link href={lessonRoute(attempt.lesson.id)}>
                                {t('Back to the lesson')}
                            </Link>
                        </Button>
                    )}
                    <Button variant="outline" asChild>
                        <Link href={show(attempt.exercise.id)}>
                            {t('Try again')}
                        </Link>
                    </Button>
                </div>
            </section>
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
        </>
    );
}
