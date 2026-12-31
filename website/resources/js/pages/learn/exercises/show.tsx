import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { useFormatDate, useT } from '@/lib/i18n';
import { exerciseTypes } from '@/lib/labels';
import { lesson as lessonRoute } from '@/routes/learn';
import { show as attemptRoute } from '@/routes/learn/exercise-attempts';
import { start } from '@/routes/learn/exercises';
import type { ExerciseAttemptSummary, LessonReference } from '@/types';

type Props = {
    exercise: {
        id: string;
        title: string;
        instruction: string | null;
        type: string;
        question_count: number;
        max_attempts: number | null;
        lesson: LessonReference | null;
    };
    attempts: ExerciseAttemptSummary[];
};

export default function ExerciseShow({ exercise, attempts }: Props) {
    const t = useT();
    const formatDate = useFormatDate();
    const [processing, setProcessing] = useState(false);
    const isOpen = attempts.some((item) => item.status === 'in_progress');
    const done = attempts.filter((item) => item.status === 'submitted');
    const left =
        exercise.max_attempts === null
            ? null
            : exercise.max_attempts - done.length;

    return (
        <div className="grid gap-8">
            <Head title={exercise.title} />
            <header>
                {exercise.lesson && (
                    <Link
                        href={lessonRoute(exercise.lesson.id)}
                        className="text-sm text-muted-foreground underline-offset-4 hover:underline"
                    >
                        {exercise.lesson.title}
                    </Link>
                )}
                <h1 className="mt-1 text-2xl font-semibold tracking-tight">
                    {exercise.title}
                </h1>
                <p className="mt-1 text-muted-foreground">
                    {t(exerciseTypes[exercise.type] ?? '')} ·{' '}
                    {t(':count questions', { count: exercise.question_count })}
                </p>
                {exercise.instruction && (
                    <p className="mt-4 max-w-prose whitespace-pre-line">
                        {exercise.instruction}
                    </p>
                )}
            </header>
            <div className="flex flex-wrap items-center gap-4">
                <Button
                    size="lg"
                    disabled={processing || (left !== null && left <= 0)}
                    onClick={() =>
                        router.post(
                            start(exercise.id),
                            {},
                            {
                                onStart: () => setProcessing(true),
                                onFinish: () => setProcessing(false),
                            },
                        )
                    }
                >
                    {isOpen
                        ? t('Continue exercise')
                        : done.length > 0
                          ? t('Try again')
                          : t('Start exercise')}
                </Button>
                {left !== null && (
                    <p className="text-sm text-muted-foreground">
                        {t(':count attempts left', {
                            count: Math.max(0, left),
                        })}
                    </p>
                )}
            </div>
            {done.length > 0 && (
                <section>
                    <h2 className="mb-3 text-lg font-semibold">
                        {t('Earlier results')}
                    </h2>
                    <ul className="divide-y overflow-hidden rounded-lg border">
                        {done.map((item) => (
                            <li key={item.id}>
                                <Link
                                    href={attemptRoute(item.id)}
                                    className="flex justify-between gap-4 px-4 py-3 hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset"
                                >
                                    <span>
                                        {t('Attempt :number', {
                                            number: item.attempt_no,
                                        })}
                                        <span className="ml-3 text-sm text-muted-foreground">
                                            {formatDate(item.submitted_at)}
                                        </span>
                                    </span>
                                    <span className="font-medium tabular-nums">
                                        {item.score_percent === null
                                            ? t('Waiting to be checked')
                                            : `${item.score_percent}%`}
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
