import { Link, usePage } from '@inertiajs/react';
import {
    AudioLines,
    BookA,
    BookOpen,
    ChartNoAxesColumn,
    Home,
    ListChecks,
    LogIn,
    ShieldCheck,
} from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import NotificationBell from '@/components/notification-bell';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserInfo } from '@/components/user-info';
import { UserMenuContent } from '@/components/user-menu-content';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useT } from '@/lib/i18n';
import { cn, toUrl } from '@/lib/utils';
import { dashboard, login } from '@/routes';
import { overview } from '@/routes/admin';
import { index as learn, progress } from '@/routes/learn';
import { index as assessments } from '@/routes/learn/assessments';
import { index as conversation } from '@/routes/learn/conversation';
import { index as vocabulary } from '@/routes/learn/vocabulary';
import type { NavItem } from '@/types';

const items: (NavItem & { prefixes?: string[] })[] = [
    { title: 'Home', href: dashboard(), icon: Home },
    {
        title: 'Learn',
        href: learn(),
        icon: BookOpen,
        prefixes: [
            '/learn/courses',
            '/learn/lessons',
            '/learn/grammar',
            '/learn/exercise',
        ],
    },
    { title: 'AI Tutor', href: conversation(), icon: AudioLines },
    { title: 'Vocabulary', href: vocabulary(), icon: BookA },
    {
        title: 'Tests',
        href: assessments(),
        icon: ListChecks,
        prefixes: ['/learn/assessment'],
    },
    {
        title: 'Progress',
        href: progress(),
        icon: ChartNoAxesColumn,
        prefixes: ['/learn/analytics'],
    },
];

/** Tata letak area siswa: navigasi di atas pada layar lebar, di bawah pada ponsel. */
export default function LearnLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const t = useT();
    const { auth, name } = usePage().props;
    const { currentUrl } = useCurrentUrl();
    const canLearn = auth.permissions.includes('learning.use');

    const isActive = (item: (typeof items)[number]) =>
        currentUrl === toUrl(item.href) ||
        [...(item.prefixes ?? []), `${toUrl(item.href)}/`].some(
            (prefix) => prefix !== '/learn/' && currentUrl.startsWith(prefix),
        );

    return (
        <div className="flex min-h-svh flex-col">
            <a
                href="#content"
                className="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-background focus:p-3"
            >
                {t('Skip to content')}
            </a>
            <header className="border-b">
                <div className="mx-auto flex h-16 w-full max-w-5xl items-center gap-6 px-4 sm:px-6">
                    <Link
                        href={dashboard()}
                        className="flex items-center gap-2 font-semibold"
                    >
                        <AppLogoIcon className="size-7 fill-primary" />
                        <span className="max-sm:sr-only">{name}</span>
                    </Link>
                    {canLearn && (
                        <nav
                            aria-label={t('Main menu')}
                            className="hidden gap-1 whitespace-nowrap lg:flex"
                        >
                            {items.map((item) => (
                                <Link
                                    key={item.title}
                                    href={item.href}
                                    aria-current={
                                        isActive(item) ? 'page' : undefined
                                    }
                                    className="rounded-md px-3 py-2 text-sm font-medium text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-[current]:bg-accent aria-[current]:text-accent-foreground"
                                >
                                    {t(item.title)}
                                </Link>
                            ))}
                        </nav>
                    )}
                    <div className="ml-auto flex items-center gap-2">
                        {auth.permissions.includes('admin.access') && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={overview()}>
                                    <ShieldCheck />
                                    {t('Admin')}
                                </Link>
                            </Button>
                        )}
                        {auth.user && <NotificationBell />}
                        {auth.user ? (
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        variant="ghost"
                                        className="h-10 max-w-48 gap-2 px-2"
                                        data-test="user-menu"
                                    >
                                        <UserInfo user={auth.user} />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="end"
                                    className="min-w-56"
                                >
                                    <UserMenuContent user={auth.user} />
                                </DropdownMenuContent>
                            </DropdownMenu>
                        ) : (
                            <Button size="sm" asChild>
                                <Link href={login()}>
                                    <LogIn />
                                    {t('Log in')}
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>
            </header>

            <main
                id="content"
                className="mx-auto w-full max-w-5xl flex-1 px-4 py-8 max-lg:pb-28 sm:px-6"
            >
                {children}
            </main>

            {canLearn && (
                <nav
                    aria-label={t('Main menu')}
                    className="fixed inset-x-0 bottom-0 z-40 grid auto-cols-fr grid-flow-col border-t bg-background pb-[env(safe-area-inset-bottom)] lg:hidden"
                >
                    {items.map((item) => (
                        <Link
                            key={item.title}
                            href={item.href}
                            aria-current={isActive(item) ? 'page' : undefined}
                            className={cn(
                                'flex min-w-0 flex-col items-center gap-1 py-2.5 text-[0.6875rem] text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset',
                                isActive(item) && 'font-medium text-primary',
                            )}
                        >
                            {item.icon && <item.icon className="size-5" />}
                            {t(item.title)}
                        </Link>
                    ))}
                </nav>
            )}
        </div>
    );
}
