import type { PropsWithChildren } from 'react';
import BandTabs from '@/components/band-tabs';
import PageBand from '@/components/page-band';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useT } from '@/lib/i18n';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editNotifications } from '@/routes/notifications/preferences';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

export default function SettingsLayout({ children }: PropsWithChildren) {
    const t = useT();
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const tabs = [
        { title: 'Profile', href: edit() },
        { title: 'Security', href: editSecurity() },
        { title: 'Notifications', href: editNotifications() },
        { title: 'Appearance', href: editAppearance() },
    ];

    return (
        <>
            <PageBand
                title={t('Settings')}
                actions={
                    <BandTabs
                        label={t('Settings')}
                        tabs={tabs.map(({ title, href }) => ({
                            title: t(title),
                            href,
                            isActive: isCurrentOrParentUrl(href),
                        }))}
                    />
                }
            />
            <div className="mt-10 grid max-w-xl gap-14">{children}</div>
        </>
    );
}
