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
import { UserAvatar } from '@/components/user-info';
import { UserMenuContent } from '@/components/user-menu-content';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useT } from '@/lib/i18n';
import type { Tone } from '@/lib/tones';
import { cn, toUrl } from '@/lib/utils';
import { dashboard, login } from '@/routes';
import { overview } from '@/routes/admin';
import { index as learn, progress } from '@/routes/learn';
import { index as assessments } from '@/routes/learn/assessments';
import { index as conversation } from '@/routes/learn/conversation';
import { index as vocabulary } from '@/routes/learn/vocabulary';
import type { NavItem } from '@/types';

const items: (NavItem & { tone: Tone; prefixes?: string[] })[] = [
    { title: 'Home', href: dashboard(), icon: Home, tone: 'tone-sun' },
    {
        title: 'Learn',
        href: learn(),
        icon: BookOpen,
        tone: 'tone-sky',
        prefixes: [
            '/learn/courses',
            '/learn/lessons',
            '/learn/grammar',
            '/learn/exercise',
        ],
    },
    {
        title: 'AI Tutor',
        href: conversation(),
        icon: AudioLines,
        tone: 'tone-coral',
    },
    {
        title: 'Vocabulary',
        href: vocabulary(),
        icon: BookA,
        tone: 'tone-mint',
    },
    {
        title: 'Tests',
        href: assessments(),
        icon: ListChecks,
        tone: 'tone-lilac',
        prefixes: ['/learn/assessment'],
    },
    {
        title: 'Progress',
        href: progress(),
        icon: ChartNoAxesColumn,
        tone: 'tone-peach',
        prefixes: ['/learn/analytics'],
    },
];

/**
 * Tata letak area siswa, seperti kotak kartu belajar: tiap bagian punya tab dengan warnanya sendiri,
 * dan tab yang terbuka menyatu dengan kepala halaman. Pada ponsel tabnya pindah ke bawah.
 */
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

    const tone = items.find(isActive)?.tone ?? 'tone-sun';

    return (
        <div className={cn('flex min-h-svh flex-col overflow-x-clip', tone)}>
            <a
                href="#content"
                className="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-background focus:p-3"
            >
                {t('Skip to content')}
            </a>
            <div className="mx-auto flex h-16 w-full max-w-6xl items-center gap-4 px-4 sm:px-6 xl:gap-8">
                <Link
                    href={dashboard()}
                    className="flex items-center gap-2 rounded-lg font-display text-xl font-extrabold tracking-tight focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <AppLogoIcon className="size-8 fill-primary" />
                    <span className="whitespace-nowrap max-sm:sr-only lg:max-xl:sr-only">
                        {name}
                    </span>
                </Link>
                {canLearn && (
                    <nav
                        aria-label={t('Main menu')}
                        className="hidden gap-1 self-end whitespace-nowrap lg:flex"
                    >
                        {items.map((item) => (
                            <Link
                                key={item.title}
                                href={item.href}
                                aria-current={
                                    isActive(item) ? 'page' : undefined
                                }
                                className={cn(
                                    item.tone,
                                    'group flex h-11 items-center gap-2 rounded-t-xl px-3.5 font-display font-semibold transition-colors hover:bg-tone-soft focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset aria-[current]:bg-tone aria-[current]:text-ink',
                                )}
                            >
                                {item.icon && (
                                    <item.icon className="size-5 text-tone-strong group-hover:animate-[wobble_350ms_ease-in-out_1] group-aria-[current]:text-ink" />
                                )}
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
                                    size="icon"
                                    className="rounded-full"
                                    aria-label={auth.user.name}
                                    data-test="user-menu"
                                >
                                    <UserAvatar user={auth.user} />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent
                                align="end"
                                className="min-w-60"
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

            <div aria-hidden className="h-1.5 bg-tone" />
            <main
                id="content"
                className="mx-auto w-full max-w-6xl flex-1 px-4 pb-16 max-lg:pb-32 sm:px-6"
            >
                {children}
            </main>

            {canLearn && (
                <nav
                    aria-label={t('Main menu')}
                    className="fixed inset-x-0 bottom-0 z-40 grid auto-cols-fr grid-flow-col border-t-2 bg-background px-1 pb-[env(safe-area-inset-bottom)] lg:hidden"
                >
                    {items.map((item) => (
                        <Link
                            key={item.title}
                            href={item.href}
                            aria-current={isActive(item) ? 'page' : undefined}
                            className={cn(
                                item.tone,
                                'group flex min-w-0 flex-col items-center gap-0.5 py-2 text-[0.6875rem] font-medium text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset aria-[current]:font-bold aria-[current]:text-foreground',
                            )}
                        >
                            <span className="grid h-8 w-12 place-items-center rounded-full transition-colors group-active:scale-90 group-aria-[current]:bg-tone group-aria-[current]:text-ink">
                                {item.icon && <item.icon className="size-5" />}
                            </span>
                            {t(item.title)}
                        </Link>
                    ))}
                </nav>
            )}
        </div>
    );
}
