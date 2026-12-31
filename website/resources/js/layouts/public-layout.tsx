import { Link, usePage } from '@inertiajs/react';
import InstituteLogo from '@/components/institute-logo';
import PublicFooter from '@/components/public-footer';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import type { Tone } from '@/lib/tones';
import { cn } from '@/lib/utils';
import {
    about,
    classes,
    dashboard,
    germany,
    home,
    levels,
    login,
    pricing,
    register,
} from '@/routes';

const items: { title: string; href: string; tone: Tone; pages: string[] }[] = [
    {
        title: 'Levels',
        href: levels.url(),
        tone: 'tone-sky',
        pages: ['levels', 'course'],
    },
    {
        title: 'Classes',
        href: classes.url(),
        tone: 'tone-coral',
        pages: ['classes'],
    },
    {
        title: 'To Germany',
        href: germany.url(),
        tone: 'tone-peach',
        pages: ['germany'],
    },
    {
        title: 'Plans',
        href: pricing.url(),
        tone: 'tone-mint',
        pages: ['pricing'],
    },
    {
        title: 'About',
        href: about.url(),
        tone: 'tone-lilac',
        pages: ['about'],
    },
];

export default function PublicLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const t = useT();
    const { component, props } = usePage();
    const { auth } = props;
    const active = items.find((item) => item.pages.includes(component));

    return (
        <div
            className={cn(
                'flex min-h-svh flex-col overflow-x-clip',
                active?.tone ?? 'tone-sun',
            )}
        >
            <a
                href="#content"
                className="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-background focus:p-3"
            >
                {t('Skip to content')}
            </a>
            <header className="mx-auto flex w-full max-w-6xl flex-wrap items-center gap-x-6 px-4 sm:px-6 md:h-16">
                <Link
                    href={home()}
                    className="flex h-16 items-center rounded-lg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <InstituteLogo />
                </Link>
                <nav
                    aria-label={t('Main menu')}
                    className="flex [scrollbar-width:none] gap-1 self-end max-md:order-3 max-md:-mx-4 max-md:w-screen max-md:overflow-x-auto max-md:px-2"
                >
                    {items.map((item) => (
                        <Link
                            key={item.title}
                            href={item.href}
                            aria-current={item === active ? 'page' : undefined}
                            className={cn(
                                item.tone,
                                'flex h-11 shrink-0 items-center rounded-t-xl px-3.5 font-display font-semibold whitespace-nowrap transition-colors hover:bg-tone-soft focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset aria-[current]:bg-tone aria-[current]:text-ink max-sm:px-2',
                            )}
                        >
                            {t(item.title)}
                        </Link>
                    ))}
                </nav>
                <div className="ml-auto flex items-center gap-2">
                    {auth.user ? (
                        <Button size="sm" asChild>
                            <Link href={dashboard()}>{t('Continue')}</Link>
                        </Button>
                    ) : (
                        <>
                            <Button size="sm" variant="ghost" asChild>
                                <Link href={login()}>{t('Log in')}</Link>
                            </Button>
                            <Button size="sm" asChild className="max-sm:hidden">
                                <Link href={register()}>
                                    {t('Create account')}
                                </Link>
                            </Button>
                        </>
                    )}
                </div>
            </header>
            <div aria-hidden className="h-1.5 bg-tone" />
            <main
                id="content"
                className="mx-auto w-full max-w-6xl flex-1 px-4 pb-20 sm:px-6"
            >
                {children}
            </main>
            <PublicFooter />
        </div>
    );
}
