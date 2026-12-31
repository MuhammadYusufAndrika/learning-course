import { Head, Link, usePage } from '@inertiajs/react';
import CourseOutline from '@/components/learn/course-outline';
import GoalList from '@/components/learn/goal-list';
import PageBand from '@/components/page-band';
import { Button } from '@/components/ui/button';
import { useDuration, useT } from '@/lib/i18n';
import { levels, register } from '@/routes';
import { course as learnCourse } from '@/routes/learn';
import type { Course as CourseType } from '@/types';

export default function Course({ course }: { course: CourseType }) {
    const t = useT();
    const duration = useDuration();
    const { auth } = usePage().props;

    return (
        <div className="grid gap-12">
            <Head title={course.title} />
            <PageBand
                back={{ href: levels(), label: t('Levels and courses') }}
                title={course.title}
                description={
                    <>
                        <p>{course.description}</p>
                        <p className="mt-3 text-base font-semibold">
                            {[
                                course.level,
                                t(':count lessons', {
                                    count: course.lesson_count,
                                }),
                                course.estimated_minutes &&
                                    duration(course.estimated_minutes * 60),
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                    </>
                }
                mood="idle"
                actions={
                    <Button size="lg" variant="ink" asChild>
                        <Link
                            href={
                                auth.user ? learnCourse(course.id) : register()
                            }
                        >
                            {auth.user
                                ? t('Open course')
                                : t('Create a free account')}
                        </Link>
                    </Button>
                }
            />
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
            <CourseOutline course={course} linked={false} />
        </div>
    );
}
