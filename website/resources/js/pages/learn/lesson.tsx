import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Check } from 'lucide-react';
import { useState } from 'react';
import ExerciseLink from '@/components/learn/exercise-link';
import GoalList from '@/components/learn/goal-list';
import LessonContent from '@/components/learn/lesson-content';
import LetterRain from '@/components/letter-rain';
import PageBand from '@/components/page-band';
import { Button } from '@/components/ui/button';
import { useStudyTime } from '@/hooks/use-study-time';
import { useT } from '@/lib/i18n';
import { edit } from '@/routes/admin/content';
import { course as courseRoute, lesson as lessonRoute } from '@/routes/learn';
import { complete } from '@/routes/learn/lesson';
import type { Lesson as LessonType } from '@/types';

export default function Lesson({
    lesson,
    preview,
}: {
    lesson: LessonType;
    preview: boolean;
}) {
    const t = useT();
    const [processing, setProcessing] = useState(false);
    const [wasCompleted] = useState(lesson.is_completed);
    const isJustFinished = lesson.is_completed && !wasCompleted;
    const needsExercise = lesson.completion.type === 'exercise_passed';

    useStudyTime(preview ? null : lesson.id);

    return (
        <article className="mx-auto grid max-w-4xl gap-12">
            <Head title={lesson.title} />
            {preview && (
                <div className="-mb-12 flex flex-wrap items-center justify-between gap-3 py-3">
                    <p>
                        {t('Preview. Students see this after it is published.')}
                    </p>
                    <Button size="sm" variant="outline" asChild>
                        <Link href={edit(['lessons', lesson.id])}>
                            {t('Back to editing')}
                        </Link>
                    </Button>
                </div>
            )}
            {isJustFinished && <LetterRain />}
            <PageBand
                back={
                    preview
                        ? undefined
                        : {
                              href: courseRoute(lesson.course.id),
                              label: lesson.course.title,
                          }
                }
                title={lesson.title}
                description={lesson.description ?? lesson.module.title}
                mood={lesson.is_completed ? 'happy' : 'idle'}
            />
            {lesson.objectives.length > 0 && (
                <section>
                    <h2 className="mb-4 text-2xl font-extrabold tracking-tight">
                        {t('After this lesson you can')}
                    </h2>
                    <GoalList goals={lesson.objectives} />
                </section>
            )}

            {lesson.contents.map((content, i) => (
                <LessonContent key={i} content={content} />
            ))}

            {lesson.exercises.length > 0 && (
                <section>
                    <h2 className="mb-4 text-2xl font-extrabold tracking-tight">
                        {t('Practice')}
                    </h2>
                    <div className="grid gap-x-3 gap-y-4 sm:grid-cols-2">
                        {lesson.exercises.map((exercise) => (
                            <ExerciseLink
                                key={exercise.id}
                                exercise={exercise}
                            />
                        ))}
                    </div>
                </section>
            )}

            {!preview && (
                <footer className="flex flex-wrap items-center gap-3 border-t-2 pt-8">
                    {lesson.previous_lesson_id && (
                        <Button size="lg" variant="ghost" asChild>
                            <Link href={lessonRoute(lesson.previous_lesson_id)}>
                                <ArrowLeft />
                                {t('Previous lesson')}
                            </Link>
                        </Button>
                    )}
                    <div className="ml-auto flex flex-wrap items-center gap-3">
                        {lesson.is_completed ? (
                            <span className="flex items-center gap-2 font-display text-lg font-bold text-success">
                                <Check
                                    className="size-6"
                                    strokeWidth={3}
                                    aria-hidden
                                />
                                {t('Finished')}
                            </span>
                        ) : needsExercise ? (
                            <p className="max-w-sm text-muted-foreground">
                                {t(
                                    'Finish every exercise with at least :percent% to complete this lesson.',
                                    {
                                        percent:
                                            lesson.completion.minimum_percent,
                                    },
                                )}
                            </p>
                        ) : (
                            <Button
                                size="lg"
                                disabled={processing}
                                onClick={() =>
                                    router.post(
                                        complete(lesson.id),
                                        {},
                                        {
                                            preserveScroll: true,
                                            onStart: () => setProcessing(true),
                                            onFinish: () =>
                                                setProcessing(false),
                                        },
                                    )
                                }
                            >
                                <Check />
                                {t('Mark as finished')}
                            </Button>
                        )}
                        {lesson.next_lesson_id && (
                            <Button
                                size="lg"
                                variant={
                                    lesson.is_completed ? 'default' : 'outline'
                                }
                                asChild
                            >
                                <Link href={lessonRoute(lesson.next_lesson_id)}>
                                    {t('Next lesson')}
                                    <ArrowRight />
                                </Link>
                            </Button>
                        )}
                    </div>
                </footer>
            )}
        </article>
    );
}
