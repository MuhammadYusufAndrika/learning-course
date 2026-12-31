import { Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import LanguageToggle from '@/components/language-toggle';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import {
    about,
    dashboard,
    home,
    levels,
    login,
    pricing,
    register,
} from '@/routes';

export default function PublicLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const t = useT();
    const { auth, name } = usePage().props;
    const link =
        'rounded text-sm font-medium text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

    return (
        <div className="flex min-h-svh flex-col">
            <header className="mx-auto flex w-full max-w-5xl flex-wrap items-center gap-x-6 gap-y-3 px-4 py-5 sm:px-6">
                <Link
                    href={home()}
                    className="flex items-center gap-2 font-semibold"
                >
                    <AppLogoIcon className="size-7 fill-primary" />
                    {name}
                </Link>
                <nav
                    aria-label={t('Main menu')}
                    className="flex gap-5 max-sm:order-3 max-sm:w-full"
                >
                    <Link href={levels()} className={link}>
                        {t('Levels and courses')}
                    </Link>
                    <Link href={pricing()} className={link}>
                        {t('Plans')}
                    </Link>
                    <Link href={about()} className={link}>
                        {t('About')}
                    </Link>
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
            <main className="mx-auto w-full max-w-5xl flex-1 px-4 pt-6 pb-20 sm:px-6">
                {children}
            </main>
            <footer className="border-t">
                <div className="mx-auto flex w-full max-w-5xl items-center justify-between px-4 py-4 text-sm text-muted-foreground sm:px-6">
                    {name}
                    <LanguageToggle />
                </div>
            </footer>
        </div>
    );
}
