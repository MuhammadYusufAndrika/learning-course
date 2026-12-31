import { Head, Link, router, usePage } from '@inertiajs/react';
import PageBand from '@/components/page-band';
import Pager from '@/components/pager';
import { Button } from '@/components/ui/button';
import { useFormatDate, useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { open, read } from '@/routes/notifications';
import { edit } from '@/routes/notifications/preferences';
import type { AppNotification, Paginated } from '@/types';

export default function Notifications({
    notifications,
}: {
    notifications: Paginated<AppNotification>;
}) {
    const t = useT();
    const formatDate = useFormatDate();
    const { unreadNotifications: unread } = usePage().props;

    return (
        <div className="grid gap-8">
            <Head title={t('Notifications')} />
            <PageBand
                title={t('Notifications')}
                actions={
                    unread > 0 && (
                        <Button
                            variant="paper"
                            onClick={() =>
                                router.post(
                                    read(),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            {t('Mark all as read')}
                        </Button>
                    )
                }
            />
            {notifications.data.length === 0 ? (
                <p className="max-w-prose text-lg text-muted-foreground">
                    {t(
                        'Nothing here yet. News about your plan, payments, and AI minutes will show up here.',
                    )}
                </p>
            ) : (
                <ul className="divide-y-2 border-y-2">
                    {notifications.data.map((item) => (
                        <li key={item.id}>
                            <Link
                                href={open(item.id)}
                                className="flex gap-4 rounded-lg px-2 py-4 hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            >
                                <span
                                    className={cn(
                                        'mt-2 size-3 shrink-0 rounded-full',
                                        item.read_at === null && 'bg-primary',
                                    )}
                                    aria-hidden
                                />
                                <span className="min-w-0">
                                    <span
                                        className={cn(
                                            'block text-lg',
                                            item.read_at === null &&
                                                'font-bold',
                                        )}
                                    >
                                        {item.title}
                                        {item.read_at === null && (
                                            <span className="sr-only">
                                                {' '}
                                                ({t('unread')})
                                            </span>
                                        )}
                                    </span>
                                    <span className="block">{item.body}</span>
                                    <span className="mt-1 block text-sm text-muted-foreground">
                                        {formatDate(item.created_at)}
                                    </span>
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
            <Pager page={notifications} />
            <Link
                href={edit()}
                className="w-fit font-semibold text-primary underline-offset-4 hover:underline"
            >
                {t('Choose which emails you get')}
            </Link>
        </div>
    );
}
