import { Head, Link, usePage } from '@inertiajs/react';
import ArticleDemo from '@/components/article-demo';
import TutorAvatar from '@/components/conversation/tutor-avatar';
import Dialogue from '@/components/learn/dialogue';
import LevelStairs from '@/components/level-stairs';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { articleTones } from '@/lib/tones';
import { cn } from '@/lib/utils';
import { dashboard, login, register } from '@/routes';
import type { Level, Tutor } from '@/types';

const coffee = [
    {
        speaker: 'Kellnerin',
        german: 'Guten Tag! Was möchten Sie?',
        translation: 'Selamat siang! Mau pesan apa?',
    },
    {
        speaker: 'Dewi',
        german: 'Ich hätte gern einen Kaffee, bitte.',
        translation: 'Saya mau satu kopi.',
    },
    {
        speaker: 'Kellnerin',
        german: 'Mit Milch?',
        translation: 'Pakai susu?',
    },
    {
        speaker: 'Dewi',
        german: 'Ja, gern. Was kostet das?',
        translation: 'Ya, boleh. Berapa harganya?',
    },
    {
        speaker: 'Kellnerin',
        german: 'Drei Euro zwanzig.',
        translation: 'Tiga euro dua puluh sen.',
    },
];

export default function Welcome({ levels }: { levels: Level[] }) {
    const t = useT();
    const [before, after] = t('German, from :articles to C2').split(
        ':articles',
    );

    return (
        <>
            <Head title={t('German from A1 to C2')} />
            <section className="band -mt-px grid items-center gap-10 pt-8 pb-14 md:grid-cols-[1.15fr_1fr] lg:gap-16 lg:pt-14 lg:pb-20">
                <div>
                    <h1 className="text-4xl leading-[1.08] font-extrabold tracking-tight sm:text-5xl lg:text-6xl">
                        {before}
                        <span
                            lang="de"
                            className="my-1 flex gap-2 sm:my-2 sm:gap-3"
                        >
                            {Object.entries(articleTones).map(
                                ([article, tone], i) => (
                                    <span
                                        key={article}
                                        className={cn(
                                            tone,
                                            'rounded-2xl bg-tone px-3 pb-1.5 hover:animate-[wobble_350ms_ease-in-out_1] sm:px-4 sm:pb-2.5',
                                            [
                                                '-rotate-3',
                                                'rotate-2',
                                                '-rotate-2',
                                            ][i],
                                        )}
                                    >
                                        {article}
                                        <span className="sr-only">, </span>
                                    </span>
                                ),
                            )}
                        </span>
                        {after}
                    </h1>
                    <p className="mt-5 max-w-lg text-xl leading-relaxed">
                        {t(
                            'Short lessons explained in Indonesian, exercises that are checked right away, and vocabulary that comes back when you are about to forget it.',
                        )}
                    </p>
                    <StartButtons className="mt-8" />
                </div>
                <ArticleDemo />
            </section>

            <section className="pt-16 lg:pt-20">
                <h2 className="text-3xl font-extrabold tracking-tight sm:text-4xl">
                    {t('Six levels, one step at a time')}
                </h2>
                <div className="mt-6 border-b-4 border-ink pb-3 md:pb-0 dark:border-foreground">
                    <LevelStairs levels={levels} />
                </div>
            </section>

            <section className="grid gap-x-16 gap-y-8 py-16 md:grid-cols-[1fr_1.3fr] lg:py-24">
                <div>
                    <h2 className="text-3xl font-extrabold tracking-tight sm:text-4xl">
                        {t('Order a coffee in German')}
                    </h2>
                    <p className="mt-4 max-w-md text-lg text-muted-foreground">
                        {t(
                            'Read the conversation, then hide the translations and see how much you understand.',
                        )}
                    </p>
                </div>
                <Dialogue lines={coffee} />
            </section>

            <section className="band -mb-20 grid items-center gap-8 py-14 tone-coral md:grid-cols-[1.3fr_1fr]">
                <div>
                    <h2 className="text-3xl font-extrabold tracking-tight sm:text-4xl">
                        {t('Then say it out loud')}
                    </h2>
                    <p className="mt-4 max-w-md text-xl leading-relaxed">
                        {t(
                            'Talk with an AI tutor, make mistakes without feeling shy, and see your corrections at the end.',
                        )}
                    </p>
                    <StartButtons className="mt-7" />
                </div>
                <div
                    aria-hidden
                    className="flex -space-x-5 justify-self-center max-md:hidden"
                >
                    {['Anna', 'Markus', 'Sophie'].map((name) => (
                        <TutorAvatar
                            key={name}
                            tutor={{ name, avatar_url: null } as Tutor}
                            className="size-32 rounded-full border-6 border-coral"
                        />
                    ))}
                </div>
            </section>
        </>
    );
}

function StartButtons({ className }: { className?: string }) {
    const t = useT();
    const { auth } = usePage().props;

    return (
        <div className={cn('flex flex-wrap gap-3', className)}>
            {auth.user ? (
                <Button size="lg" variant="ink" asChild>
                    <Link href={dashboard()}>{t('Continue learning')}</Link>
                </Button>
            ) : (
                <>
                    <Button size="lg" variant="ink" asChild>
                        <Link href={register()}>{t('Start learning')}</Link>
                    </Button>
                    <Button size="lg" variant="paper" asChild>
                        <Link href={login()}>{t('Log in')}</Link>
                    </Button>
                </>
            )}
        </div>
    );
}
