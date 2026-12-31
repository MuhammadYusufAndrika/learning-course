import { ListChecks, Signpost } from 'lucide-react';
import PracticeLink from '@/components/learn/practice-link';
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

    return (
        <PracticeLink
            href={show(assessment.id)}
            icon={assessment.type === 'placement' ? Signpost : ListChecks}
            title={assessment.title}
            detail={[
                t(assessmentTypes[assessment.type] ?? ''),
                t(':count questions', { count: assessment.question_count }),
                duration(assessment.time_limit_seconds),
            ].join(' · ')}
            best={assessment.best_percent}
            isPassed={assessment.is_passed}
            isLocked={assessment.is_locked}
        />
    );
}
