import { Head, Link } from '@inertiajs/react';
import AssessmentLink from '@/components/learn/assessment-link';
import CourseOutline from '@/components/learn/course-outline';
import ProgressBar from '@/components/learn/progress-bar';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { lesson as lessonRoute } from '@/routes/learn';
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
        <div className="grid gap-10">
            <Head title={course.title} />
            <header>
                <p className="font-medium text-primary">{course.level}</p>
                <h1 className="mt-1 text-2xl font-semibold tracking-tight">
                    {course.title}
                </h1>
                <p className="mt-2 max-w-prose text-muted-foreground">
                    {course.description}
                </p>
                {progress && (
                    <div className="mt-5 flex max-w-md items-center gap-3">
                        <ProgressBar
                            percent={progress.percent}
                            label={t('Progress')}
                            className="flex-1"
                        />
                        <span className="text-sm tabular-nums">
                            {t(':completed of :total lessons', {
                                completed: progress.completed,
                                total: progress.total,
                            })}
                        </span>
                    </div>
                )}
                {next && (
                    <Button size="lg" className="mt-5" asChild>
                        <Link href={lessonRoute(next.id)}>
                            {progress && progress.completed > 0
                                ? t('Continue: :title', { title: next.title })
                                : t('Start with: :title', {
                                      title: next.title,
                                  })}
                        </Link>
                    </Button>
                )}
            </header>
            {course.objectives.length > 0 && (
                <section>
                    <h2 className="text-lg font-semibold">
                        {t('What you will be able to do')}
                    </h2>
                    <ul className="mt-2 grid max-w-prose list-disc gap-1 pl-5">
                        {course.objectives.map((goal) => (
                            <li key={goal}>{goal}</li>
                        ))}
                    </ul>
                </section>
            )}
            <CourseOutline course={course} linked />
            {assessments.length > 0 && (
                <section>
                    <h2 className="mb-3 text-lg font-semibold">{t('Tests')}</h2>
                    <div className="grid gap-2">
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
