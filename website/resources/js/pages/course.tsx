import { Head, Link, usePage } from '@inertiajs/react';
import CourseOutline from '@/components/learn/course-outline';
import { Button } from '@/components/ui/button';
import { useDuration, useT } from '@/lib/i18n';
import { register } from '@/routes';
import { course as learnCourse } from '@/routes/learn';
import type { Course as CourseType } from '@/types';

export default function Course({ course }: { course: CourseType }) {
    const t = useT();
    const duration = useDuration();
    const { auth } = usePage().props;

    return (
        <>
            <Head title={course.title} />
            <p className="font-medium text-primary">{course.level}</p>
            <h1 className="mt-1 text-3xl font-semibold tracking-tight">
                {course.title}
            </h1>
            <p className="mt-3 max-w-prose text-lg text-muted-foreground">
                {course.description}
            </p>
            <p className="mt-3 text-sm text-muted-foreground">
                {t(':count lessons', { count: course.lesson_count })}
                {course.estimated_minutes &&
                    ` · ${duration(course.estimated_minutes * 60)}`}
            </p>
            <Button size="lg" className="mt-6" asChild>
                <Link href={auth.user ? learnCourse(course.id) : register()}>
                    {auth.user ? t('Open course') : t('Create a free account')}
                </Link>
            </Button>
            {course.objectives.length > 0 && (
                <section className="mt-10">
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
            <div className="mt-10">
                <CourseOutline course={course} linked={false} />
            </div>
        </>
    );
}
