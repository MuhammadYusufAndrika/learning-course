import { Link } from '@inertiajs/react';
import ProgressBar from '@/components/learn/progress-bar';
import { useDuration, useT } from '@/lib/i18n';
import { levelTone } from '@/lib/tones';
import { cn } from '@/lib/utils';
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
            className={cn(
                levelTone(course.level),
                'group flex press flex-col overflow-hidden rounded-3xl border-2 bg-card hover:border-tone-strong hover:[--edge:var(--tone-strong)] focus-visible:ring-3 focus-visible:ring-ring focus-visible:outline-none',
            )}
        >
            {course.thumbnail_url ? (
                <img
                    src={course.thumbnail_url}
                    alt=""
                    className="aspect-video w-full object-cover"
                />
            ) : (
                <div
                    aria-hidden
                    className="relative h-32 overflow-hidden bg-tone"
                >
                    <span className="absolute -bottom-7 left-4 font-display text-9xl leading-none font-extrabold tracking-tighter text-ink transition-transform duration-300 group-hover:-translate-y-3">
                        {course.level}
                    </span>
                </div>
            )}
            <div className="flex flex-1 flex-col gap-2 p-5">
                <h3 className="text-xl leading-snug font-bold">
                    {course.title}
                </h3>
                <p className="line-clamp-2 text-muted-foreground">
                    {course.description}
                </p>
                <p className="mt-auto pt-2 text-sm font-medium">
                    {[
                        t(':count lessons', { count: course.lesson_count }),
                        course.estimated_minutes &&
                            duration(course.estimated_minutes * 60),
                        course.access_tier === 'premium' && t('Paid plan'),
                    ]
                        .filter(Boolean)
                        .join(' · ')}
                </p>
                {course.is_enrolled && progress && (
                    <div className="flex items-center gap-3">
                        <ProgressBar
                            percent={progress.percent}
                            label={t('Progress')}
                            className="flex-1"
                        />
                        <span className="text-sm font-semibold tabular-nums">
                            {progress.percent}%
                        </span>
                    </div>
                )}
            </div>
        </Link>
    );
}
