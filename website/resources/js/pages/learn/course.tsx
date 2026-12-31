import { Head, Link } from '@inertiajs/react';
import AssessmentLink from '@/components/learn/assessment-link';
import CourseOutline from '@/components/learn/course-outline';
import GoalList from '@/components/learn/goal-list';
import ProgressBar from '@/components/learn/progress-bar';
import PageBand from '@/components/page-band';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { index as learn, lesson as lessonRoute } from '@/routes/learn';
import type { AssessmentSummary, Course } from '@/types';

export default function LearnCourse({
    course,
    assessments,
}: {
    course: Course;
    assessments: AssessmentSummary[];
}) {
    const t = useT();
    const { progress } = course;
    const next = course.modules
        ?.flatMap((module) => module.lessons)
        .find((lesson) => !lesson.is_completed && !lesson.is_locked);

    return (
        <div className="grid gap-12">
            <Head title={course.title} />
            <PageBand
                back={{ href: learn(), label: t('Learn') }}
                title={course.title}
                description={course.description}
                mood={progress?.percent === 100 ? 'happy' : 'idle'}
                actions={
                    next && (
                        <Button size="lg" variant="ink" asChild>
                            <Link href={lessonRoute(next.id)}>
                                {progress && progress.completed > 0
                                    ? t('Continue: :title', {
                                          title: next.title,
                                      })
                                    : t('Start with: :title', {
                                          title: next.title,
                                      })}
                            </Link>
                        </Button>
                    )
                }
            >
                {progress && (
                    <div className="mt-6 flex max-w-md items-center gap-3">
                        <ProgressBar
                            percent={progress.percent}
                            label={t('Progress')}
                            className="flex-1 bg-white/60 [--fill:var(--ink)]"
                        />
                        <span className="font-semibold tabular-nums">
                            {t(':completed of :total lessons', {
                                completed: progress.completed,
                                total: progress.total,
                            })}
                        </span>
                    </div>
                )}
            </PageBand>
            {course.objectives.length > 0 && (
                <section>
                    <h2 className="text-2xl font-extrabold tracking-tight">
                        {t('What you will be able to do')}
                    </h2>
                    <GoalList
                        goals={course.objectives}
                        className="mt-4 max-w-none sm:grid-cols-2"
                    />
                </section>
            )}
            <CourseOutline course={course} linked nextId={next?.id} />
            {assessments.length > 0 && (
                <section className="tone-lilac">
                    <h2 className="mb-4 text-2xl font-extrabold tracking-tight">
                        {t('Tests')}
                    </h2>
                    <div className="grid gap-x-3 gap-y-4 sm:grid-cols-2">
                        {assessments.map((assessment) => (
                            <AssessmentLink
                                key={assessment.id}
                                assessment={assessment}
                            />
                        ))}
                    </div>
                </section>
            )}
        </div>
    );
}
