import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import PageBand from '@/components/page-band';
import ResultList from '@/components/practice/result-list';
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
        <div className="mx-auto grid max-w-4xl gap-12">
            <Head title={exercise.title} />
            <PageBand
                back={
                    exercise.lesson
                        ? {
                              href: lessonRoute(exercise.lesson.id),
                              label: exercise.lesson.title,
                          }
                        : undefined
                }
                title={exercise.title}
                description={[
                    t(exerciseTypes[exercise.type] ?? ''),
                    t(':count questions', { count: exercise.question_count }),
                ].join(' · ')}
                mood="idle"
                actions={
                    <>
                        <Button
                            size="lg"
                            variant="ink"
                            disabled={
                                processing || (left !== null && left <= 0)
                            }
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
                            <p>
                                {t(':count attempts left', {
                                    count: Math.max(0, left),
                                })}
                            </p>
                        )}
                    </>
                }
            />
            {exercise.instruction && (
                <p className="max-w-prose text-lg whitespace-pre-line">
                    {exercise.instruction}
                </p>
            )}
            {done.length > 0 && (
                <ResultList
                    items={done.map((item) => ({
                        id: item.id,
                        href: attemptRoute(item.id),
                        title: t('Attempt :number', {
                            number: item.attempt_no,
                        }),
                        detail: formatDate(item.submitted_at),
                        score:
                            item.score_percent === null
                                ? t('Waiting to be checked')
                                : `${item.score_percent}%`,
                    }))}
                />
            )}
        </div>
    );
}
