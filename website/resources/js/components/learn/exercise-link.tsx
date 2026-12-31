import { Link } from '@inertiajs/react';
import { ChevronRight, Lock } from 'lucide-react';
import { useT } from '@/lib/i18n';
import { exerciseTypes } from '@/lib/labels';
import { show } from '@/routes/learn/exercises';
import type { ExerciseSummary } from '@/types';

export default function ExerciseLink({
    exercise,
}: {
    exercise: ExerciseSummary;
}) {
    const t = useT();
    const detail = [
        t(exerciseTypes[exercise.type] ?? ''),
        t(':count questions', { count: exercise.question_count }),
        exercise.best_percent !== null &&
            t('best :percent%', { percent: exercise.best_percent }),
    ].filter(Boolean);

    return (
        <Link
            href={show(exercise.id)}
            className="flex items-center gap-3 rounded-lg border px-4 py-3 hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <div className="min-w-0 flex-1">
                <p className="font-medium">{exercise.title}</p>
                <p className="text-sm text-muted-foreground">
                    {detail.join(' · ')}
                </p>
            </div>
            {exercise.is_locked ? (
                <Lock className="size-4" aria-label={t('Paid plan')} />
            ) : (
                <ChevronRight className="size-4 text-muted-foreground" />
            )}
        </Link>
    );
}
