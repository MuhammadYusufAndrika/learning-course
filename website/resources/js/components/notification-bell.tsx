import { Link, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { index } from '@/routes/notifications';

export default function NotificationBell() {
    const t = useT();
    const { unreadNotifications: count } = usePage().props;

    return (
        <Button variant="ghost" size="icon" asChild className="relative">
            <Link
                href={index()}
                aria-label={
                    count > 0
                        ? t('Notifications, :count unread', { count })
                        : t('Notifications')
                }
            >
                <Bell />
                {count > 0 && (
                    <span
                        aria-hidden
                        className="absolute top-0.5 right-0.5 min-w-4 rounded-full bg-die px-1 text-center text-[0.625rem] leading-4 font-semibold text-background tabular-nums"
                    >
                        {count > 9 ? '9+' : count}
                    </span>
                )}
            </Link>
        </Button>
    );
}
