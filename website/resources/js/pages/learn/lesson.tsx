import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Check } from 'lucide-react';
import { useState } from 'react';
import ExerciseLink from '@/components/learn/exercise-link';
import LessonContent from '@/components/learn/lesson-content';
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
    const needsExercise = lesson.completion.type === 'exercise_passed';

    useStudyTime(preview ? null : lesson.id);

    return (
        <article className="grid gap-10">
            <Head title={lesson.title} />
            {preview && (
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-accent px-4 py-3 text-sm">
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
            <header>
                <p className="text-sm text-muted-foreground">
                    {preview ? (
                        lesson.course.title
                    ) : (
                        <Link
                            href={courseRoute(lesson.course.id)}
                            className="underline-offset-4 hover:underline"
                        >
                            {lesson.course.title}
                        </Link>
                    )}
                    {' · '}
                    {lesson.module.title}
                </p>
                <h1 className="mt-1 text-3xl font-semibold tracking-tight">
                    {lesson.title}
                </h1>
                {lesson.description && (
                    <p className="mt-3 max-w-prose text-lg text-muted-foreground">
                        {lesson.description}
                    </p>
                )}
                {lesson.objectives.length > 0 && (
                    <ul className="mt-4 grid max-w-prose list-disc gap-1 pl-5">
                        {lesson.objectives.map((goal) => (
                            <li key={goal}>{goal}</li>
                        ))}
                    </ul>
                )}
            </header>

            {lesson.contents.map((content, i) => (
                <LessonContent key={i} content={content} />
            ))}

            {lesson.exercises.length > 0 && (
                <section>
                    <h2 className="mb-3 text-xl font-semibold">
                        {t('Practice')}
                    </h2>
                    <div className="grid gap-2">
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
                <footer className="flex flex-wrap items-center gap-3 border-t pt-6">
                    {lesson.previous_lesson_id && (
                        <Button variant="ghost" asChild>
                            <Link href={lessonRoute(lesson.previous_lesson_id)}>
                                <ArrowLeft />
                                {t('Previous lesson')}
                            </Link>
                        </Button>
                    )}
                    <div className="ml-auto flex flex-wrap items-center gap-3">
                        {lesson.is_completed ? (
                            <span className="flex items-center gap-2 font-medium text-success">
                                <Check className="size-5" aria-hidden />
                                {t('Finished')}
                            </span>
                        ) : needsExercise ? (
                            <p className="text-sm text-muted-foreground">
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
