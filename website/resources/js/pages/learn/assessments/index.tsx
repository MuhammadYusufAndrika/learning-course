import { Head } from '@inertiajs/react';
import AssessmentLink from '@/components/learn/assessment-link';
import PageBand from '@/components/page-band';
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
            <PageBand
                title={t('Tests')}
                description={
                    assessments.length === 0
                        ? t('No tests are available yet.')
                        : t(
                              'See how far you have come. Mistakes are fine here.',
                          )
                }
                mood="think"
            />
            {groups
                .filter(([, , items]) => items.length > 0)
                .map(([title, description, items]) => (
                    <section key={title}>
                        <h2 className="text-2xl font-extrabold tracking-tight">
                            {t(title)}
                        </h2>
                        <p className="mt-1 mb-4 text-muted-foreground">
                            {t(description)}
                        </p>
                        <div className="grid gap-x-3 gap-y-4 sm:grid-cols-2">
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
