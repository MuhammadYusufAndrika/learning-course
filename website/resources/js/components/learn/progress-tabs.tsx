import BandTabs from '@/components/band-tabs';
import PageBand from '@/components/page-band';
import { useT } from '@/lib/i18n';
import { analytics, progress } from '@/routes/learn';

/** Judul halaman Progres dan perpindahan ke Analitik. */
export default function ProgressTabs({
    active,
}: {
    active: 'progress' | 'analytics';
}) {
    const t = useT();
    const isProgress = active === 'progress';

    return (
        <PageBand
            title={
                isProgress
                    ? t('Look how far you have come')
                    : t('Your study habits')
            }
            mood="happy"
            actions={
                <BandTabs
                    label={t('Progress')}
                    tabs={[
                        {
                            title: t('Progress'),
                            href: progress(),
                            isActive: isProgress,
                        },
                        {
                            title: t('Analytics'),
                            href: analytics(),
                            isActive: !isProgress,
                        },
                    ]}
                />
            }
        />
    );
}
