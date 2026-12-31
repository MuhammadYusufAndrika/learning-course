import { Link } from '@inertiajs/react';
import { Check, Lock } from 'lucide-react';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { lesson as lessonRoute } from '@/routes/learn';
import type { LessonSummary } from '@/types';

/** Satu kartu lesson, berwarna sesuai kelas `tone-*` di induknya. Tanpa `linked` hanya menampilkan informasi. */
export default function LessonRow({
    lesson,
    number,
    linked = true,
    showCourse = false,
    isNext = false,
}: {
    lesson: LessonSummary;
    number?: number;
    linked?: boolean;
    showCourse?: boolean;
    isNext?: boolean;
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
                    'grid size-12 shrink-0 place-items-center rounded-xl bg-tone font-display text-xl font-extrabold text-ink tabular-nums',
                    lesson.is_completed && 'bg-tone-strong text-background',
                    lesson.is_locked && 'bg-muted text-muted-foreground',
                )}
            >
                {lesson.is_completed ? (
                    <Check
                        className="size-6"
                        strokeWidth={3}
                        aria-label={t('Finished')}
                    />
                ) : lesson.is_locked ? (
                    <Lock className="size-5" aria-hidden />
                ) : (
                    number
                )}
            </span>
            <span className="min-w-0 flex-1">
                {isNext && (
                    <span className="block text-sm font-bold text-tone-strong">
                        {t('Up next')}
                    </span>
                )}
                <span className="block font-display text-lg leading-snug font-semibold">
                    {lesson.title}
                </span>
                {detail.length > 0 && (
                    <span className="block text-sm text-muted-foreground">
                        {detail.join(' · ')}
                    </span>
                )}
            </span>
        </>
    );
    const className = cn(
        'flex h-full items-center gap-4 rounded-2xl border-2 bg-card p-3 pr-4',
        isNext && 'border-tone-strong bg-tone-soft [--edge:var(--tone-strong)]',
    );

    return linked ? (
        <Link
            href={lessonRoute(lesson.id)}
            className={cn(
                className,
                'press hover:border-tone-strong hover:[--edge:var(--tone-strong)] focus-visible:ring-3 focus-visible:ring-ring focus-visible:outline-none',
            )}
        >
            {content}
        </Link>
    ) : (
        <div className={className}>{content}</div>
    );
}
