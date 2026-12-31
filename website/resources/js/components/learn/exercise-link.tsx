import { PencilLine } from 'lucide-react';
import PracticeLink from '@/components/learn/practice-link';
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

    return (
        <PracticeLink
            href={show(exercise.id)}
            icon={PencilLine}
            title={exercise.title}
            detail={[
                t(exerciseTypes[exercise.type] ?? ''),
                t(':count questions', { count: exercise.question_count }),
            ].join(' · ')}
            best={exercise.best_percent}
            isLocked={exercise.is_locked}
        />
    );
}
