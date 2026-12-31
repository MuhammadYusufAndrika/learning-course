import { Head, Link, usePage } from '@inertiajs/react';
import ArticleDemo from '@/components/article-demo';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { dashboard, levels as levelsRoute, login, register } from '@/routes';
import type { Level } from '@/types';

export default function Welcome({ levels }: { levels: Level[] }) {
    const t = useT();
    const { auth } = usePage().props;

    return (
        <>
            <Head title={t('German from A1 to C2')} />
            <section className="grid items-center gap-10 pb-16 md:grid-cols-[1.2fr_1fr] md:pt-8">
                <div>
                    <h1 className="text-4xl font-semibold tracking-tight text-balance sm:text-5xl">
                        {t('German from A1 to C2')}
                    </h1>
                    <p className="mt-5 max-w-xl text-lg text-muted-foreground">
                        {t(
                            'Short lessons explained in Indonesian, exercises that are checked right away, and vocabulary that comes back when you are about to forget it.',
                        )}
                    </p>
                    <div className="mt-8 flex flex-wrap gap-3">
                        {auth.user ? (
                            <Button size="lg" asChild>
                                <Link href={dashboard()}>
                                    {t('Continue learning')}
                                </Link>
                            </Button>
                        ) : (
                            <>
                                <Button size="lg" asChild>
                                    <Link href={register()}>
                                        {t('Start learning')}
                                    </Link>
                                </Button>
                                <Button size="lg" variant="outline" asChild>
                                    <Link href={login()}>{t('Log in')}</Link>
                                </Button>
                            </>
                        )}
                    </div>
                </div>
                <ArticleDemo />
            </section>

            <section>
                <h2 className="text-2xl font-semibold tracking-tight">
                    {t('Six levels, one step at a time')}
                </h2>
                <ol className="mt-8 grid gap-2 md:grid-cols-6 md:items-end">
                    {levels.map((level, i) => (
                        <li
                            key={level.code}
                            className="md:h-(--step)"
                            style={
                                {
                                    '--step': `${9 + i * 2}rem`,
                                } as React.CSSProperties
                            }
                        >
                            <Link
                                href={`${levelsRoute.url()}#${level.code}`}
                                className="flex h-full gap-4 rounded-md bg-accent p-4 text-accent-foreground hover:bg-primary hover:text-primary-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:flex-col md:gap-2"
                            >
                                <span className="text-2xl font-semibold">
                                    {level.code}
                                </span>
                                <span className="text-sm">{level.focus}</span>
                            </Link>
                        </li>
                    ))}
                </ol>
            </section>
        </>
    );
}
