import { Link } from '@inertiajs/react';
import { Check, ChevronRight, Lock } from 'lucide-react';
import { useDuration, useT } from '@/lib/i18n';
import { assessmentTypes } from '@/lib/labels';
import { show } from '@/routes/learn/assessments';
import type { AssessmentSummary } from '@/types';

export default function AssessmentLink({
    assessment,
}: {
    assessment: AssessmentSummary;
}) {
    const t = useT();
    const duration = useDuration();
    const detail = [
        t(assessmentTypes[assessment.type] ?? ''),
        t(':count questions', { count: assessment.question_count }),
        duration(assessment.time_limit_seconds),
        assessment.best_percent !== null &&
            t('best :percent%', { percent: assessment.best_percent }),
    ].filter(Boolean);

    return (
        <Link
            href={show(assessment.id)}
            className="flex items-center gap-3 rounded-lg border px-4 py-3 hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <div className="min-w-0 flex-1">
                <p className="font-medium">{assessment.title}</p>
                <p className="text-sm text-muted-foreground">
                    {detail.join(' · ')}
                </p>
            </div>
            {assessment.is_passed && (
                <Check
                    className="size-5 text-success"
                    aria-label={t('Passed')}
                />
            )}
            {assessment.is_locked ? (
                <Lock className="size-4" aria-label={t('Paid plan')} />
            ) : (
                <ChevronRight className="size-4 text-muted-foreground" />
            )}
        </Link>
    );
}
