import { Head } from '@inertiajs/react';
import AssessmentLink from '@/components/learn/assessment-link';
import { useT } from '@/lib/i18n';
import type { AssessmentSummary } from '@/types';

export default function AssessmentIndex({
    assessments,
}: {
    assessments: AssessmentSummary[];
}) {
    const t = useT();
    const groups: [string, string, AssessmentSummary[]][] = [
        [
            'Find your level',
            'Not sure where to begin? This test suggests a starting level.',
            assessments.filter((item) => item.type === 'placement'),
        ],
        [
            'Check what you learned',
            'Take these after finishing a module or course.',
            assessments.filter((item) => item.type !== 'placement'),
        ],
    ];

    return (
        <div className="grid gap-10">
            <Head title={t('Tests')} />
            <h1 className="text-2xl font-semibold tracking-tight">
                {t('Tests')}
            </h1>
            {assessments.length === 0 && (
                <p className="text-muted-foreground">
                    {t('No tests are available yet.')}
                </p>
            )}
            {groups
                .filter(([, , items]) => items.length > 0)
                .map(([title, description, items]) => (
                    <section key={title}>
                        <h2 className="text-lg font-semibold">{t(title)}</h2>
                        <p className="mb-3 text-muted-foreground">
                            {t(description)}
                        </p>
                        <div className="grid gap-2">
                            {items.map((assessment) => (
                                <AssessmentLink
                                    key={assessment.id}
                                    assessment={assessment}
                                />
                            ))}
                        </div>
                    </section>
                ))}
        </div>
    );
}
