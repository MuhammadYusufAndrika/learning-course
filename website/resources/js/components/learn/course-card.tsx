import { Link } from '@inertiajs/react';
import ProgressBar from '@/components/learn/progress-bar';
import { Badge } from '@/components/ui/badge';
import { useDuration, useT } from '@/lib/i18n';
import type { Course } from '@/types';

export default function CourseCard({
    course,
    href,
}: {
    course: Course;
    href: string;
}) {
    const t = useT();
    const duration = useDuration();
    const { progress } = course;

    return (
        <Link
            href={href}
            className="flex flex-col overflow-hidden rounded-lg border hover:border-primary focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            {course.thumbnail_url && (
                <img
                    src={course.thumbnail_url}
                    alt=""
                    className="aspect-video w-full object-cover"
                />
            )}
            <div className="flex flex-1 flex-col gap-2 p-4">
                <div className="flex items-start justify-between gap-2">
                    <h3 className="font-semibold">{course.title}</h3>
                    {course.access_tier === 'premium' && (
                        <Badge variant="secondary">{t('Paid plan')}</Badge>
                    )}
                </div>
                <p className="line-clamp-2 text-sm text-muted-foreground">
                    {course.description}
                </p>
                <p className="mt-auto pt-2 text-sm text-muted-foreground">
                    {t(':count lessons', { count: course.lesson_count })}
                    {course.estimated_minutes &&
                        ` · ${duration(course.estimated_minutes * 60)}`}
                </p>
                {course.is_enrolled && progress && (
                    <div className="flex items-center gap-3">
                        <ProgressBar
                            percent={progress.percent}
                            label={t('Progress')}
                            className="flex-1"
                        />
                        <span className="text-sm tabular-nums">
                            {progress.percent}%
                        </span>
                    </div>
                )}
            </div>
        </Link>
    );
}
