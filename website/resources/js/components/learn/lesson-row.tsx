import { Link } from '@inertiajs/react';
import { Check, Lock } from 'lucide-react';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { lesson as lessonRoute } from '@/routes/learn';
import type { LessonSummary } from '@/types';

/** Satu lesson di daftar. Tanpa `href` baris hanya menampilkan informasi. */
export default function LessonRow({
    lesson,
    number,
    linked = true,
    showCourse = false,
}: {
    lesson: LessonSummary;
    number?: number;
    linked?: boolean;
    showCourse?: boolean;
}) {
    const t = useT();
    const detail = [
        showCourse && lesson.course_title,
        lesson.estimated_minutes &&
            t(':count min', { count: lesson.estimated_minutes }),
        lesson.is_locked && t('Paid plan'),
    ].filter(Boolean);
    const content = (
        <>
            <span
                className={cn(
                    'flex size-7 shrink-0 items-center justify-center rounded-full border text-sm tabular-nums',
                    lesson.is_completed &&
                        'border-primary bg-primary text-primary-foreground',
                )}
            >
                {lesson.is_completed ? (
                    <Check className="size-4" aria-label={t('Finished')} />
                ) : lesson.is_locked ? (
                    <Lock className="size-3.5" aria-hidden />
                ) : (
                    number
                )}
            </span>
            <span className="min-w-0 flex-1">
                <span className="block font-medium">{lesson.title}</span>
                {detail.length > 0 && (
                    <span className="block text-sm text-muted-foreground">
                        {detail.join(' · ')}
                    </span>
                )}
            </span>
        </>
    );
    const className = 'flex items-center gap-4 px-4 py-3';

    return linked ? (
        <Link
            href={lessonRoute(lesson.id)}
            className={cn(
                className,
                'hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
            )}
        >
            {content}
        </Link>
    ) : (
        <div className={className}>{content}</div>
    );
}
