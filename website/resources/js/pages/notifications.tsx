import { Head, Link, router, usePage } from '@inertiajs/react';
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
        <div className="grid gap-6">
            <Head title={t('Notifications')} />
            <div className="flex flex-wrap items-center justify-between gap-4">
                <h1 className="text-2xl font-semibold tracking-tight">
                    {t('Notifications')}
                </h1>
                {unread > 0 && (
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() =>
                            router.post(read(), {}, { preserveScroll: true })
                        }
                    >
                        {t('Mark all as read')}
                    </Button>
                )}
            </div>
            {notifications.data.length === 0 ? (
                <p className="text-muted-foreground">
                    {t(
                        'Nothing here yet. News about your plan, payments, and AI minutes will show up here.',
                    )}
                </p>
            ) : (
                <ul className="divide-y overflow-hidden rounded-lg border">
                    {notifications.data.map((item) => (
                        <li key={item.id}>
                            <Link
                                href={open(item.id)}
                                className="flex gap-3 px-4 py-3 hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset"
                            >
                                <span
                                    className={cn(
                                        'mt-2 size-2 shrink-0 rounded-full',
                                        item.read_at === null && 'bg-primary',
                                    )}
                                    aria-hidden
                                />
                                <span className="min-w-0">
                                    <span
                                        className={cn(
                                            'block',
                                            item.read_at === null &&
                                                'font-semibold',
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
                                    <span className="block text-sm">
                                        {item.body}
                                    </span>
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
                className="text-sm font-medium underline underline-offset-4"
            >
                {t('Choose which emails you get')}
            </Link>
        </div>
    );
}
