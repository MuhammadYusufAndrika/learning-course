import { Head, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import { useT } from '@/lib/i18n';
import { edit, update } from '@/routes/notifications/preferences';

export default function NotificationSettings({
    preferences,
}: {
    preferences: {
        type: string;
        label: string;
        email: boolean | null;
        push: boolean | null;
    }[];
}) {
    const t = useT();

    return (
        <>
            <Head title={t('Notifications')} />
            <h1 className="sr-only">{t('Notifications')}</h1>
            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('Notifications')}
                    description={t(
                        'Messages about payments are always sent. Phone messages need the Android app.',
                    )}
                />
                <table className="w-full max-w-lg text-left">
                    <thead>
                        <tr className="border-b text-sm text-muted-foreground">
                            <th className="py-2 font-medium">{t('Message')}</th>
                            <th className="px-3 py-2 text-center font-medium">
                                {t('Email')}
                            </th>
                            <th className="px-3 py-2 text-center font-medium">
                                {t('Phone')}
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {preferences.map((item) => (
                            <tr key={item.type}>
                                <th className="py-3 pr-3 font-normal">
                                    {t(item.label)}
                                </th>
                                {(['email', 'push'] as const).map((channel) => (
                                    <td
                                        key={channel}
                                        className="px-3 py-3 text-center"
                                    >
                                        {item[channel] !== null && (
                                            <input
                                                type="checkbox"
                                                aria-label={`${t(item.label)}: ${t(channel === 'email' ? 'Email' : 'Phone')}`}
                                                checked={item[channel]}
                                                onChange={(event) =>
                                                    router.put(
                                                        update(),
                                                        {
                                                            type: item.type,
                                                            [channel]:
                                                                event.target
                                                                    .checked,
                                                        },
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                                className="size-4 accent-primary"
                                            />
                                        )}
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </>
    );
}

NotificationSettings.layout = {
    breadcrumbs: [{ title: 'Notifications', href: edit() }],
};
