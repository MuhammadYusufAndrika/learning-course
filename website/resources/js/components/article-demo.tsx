import { ArrowRight } from 'lucide-react';
import { useEffect, useEffectEvent, useState } from 'react';
import SpeakButton from '@/components/learn/speak-button';
import Mascot from '@/components/mascot';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { articleTones } from '@/lib/tones';
import { cn } from '@/lib/utils';

const words = [
    { german: 'Haus', article: 'das', meaning: 'rumah' },
    { german: 'Tisch', article: 'der', meaning: 'meja' },
    { german: 'Lampe', article: 'die', meaning: 'lampu' },
    { german: 'Buch', article: 'das', meaning: 'buku' },
    { german: 'Stadt', article: 'die', meaning: 'kota' },
    { german: 'Schlüssel', article: 'der', meaning: 'kunci' },
    { german: 'Mädchen', article: 'das', meaning: 'anak perempuan' },
    { german: 'Apfel', article: 'der', meaning: 'apel' },
    { german: 'Blume', article: 'die', meaning: 'bunga' },
    { german: 'Brot', article: 'das', meaning: 'roti' },
];
const articles = Object.keys(articleTones);

/** Permainan kecil: tebak artikelnya, lalu kartu berubah ke warna artikel itu. */
export default function ArticleDemo({ className }: { className?: string }) {
    const t = useT();
    const [index, setIndex] = useState(0);
    const [wrong, setWrong] = useState<string[]>([]);
    const [solved, setSolved] = useState(false);
    const [streak, setStreak] = useState(0);
    const word = words[index % words.length];

    const guess = (article: string) => {
        if (solved || wrong.includes(article)) {
            return;
        }

        if (article === word.article) {
            setSolved(true);
            setStreak(wrong.length === 0 ? streak + 1 : 0);
        } else {
            setWrong([...wrong, article]);
            setStreak(0);
        }
    };
    const next = () => {
        setIndex(index + 1);
        setWrong([]);
        setSolved(false);
    };

    const onKey = useEffectEvent((event: KeyboardEvent) => {
        const target = event.target as HTMLElement;

        if (
            event.ctrlKey ||
            event.metaKey ||
            event.altKey ||
            target.closest('input, textarea, select, [role="dialog"]')
        ) {
            return;
        }

        const article = articles[Number(event.key) - 1];

        if (article !== undefined) {
            guess(article);
        }
    });

    useEffect(() => {
        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    return (
        <div
            className={cn(
                solved ? articleTones[word.article] : 'tone-sun',
                'relative flex flex-col rounded-[2rem] border-2 border-ink/10 bg-white p-5 text-ink transition-colors duration-300 sm:p-7',
                solved && 'bg-tone',
                className,
            )}
        >
            <div className="flex items-start justify-between gap-4">
                <p className="font-display text-lg font-semibold">
                    {t('Which article is right?')}
                </p>
                {streak > 1 && (
                    <p
                        key={streak}
                        className="animate-in rounded-lg bg-ink px-2.5 py-1 text-sm font-bold text-white zoom-in-50"
                    >
                        {t(':count in a row', { count: streak })}
                    </p>
                )}
            </div>
            <div
                key={index}
                className="flex min-h-40 flex-1 animate-in items-center justify-between gap-3 duration-300 fade-in slide-in-from-right-8 sm:min-h-48"
            >
                <p
                    lang="de"
                    className="min-w-0 font-display text-5xl leading-none font-extrabold tracking-tight sm:text-6xl"
                >
                    <span
                        className={cn(
                            'block text-3xl sm:text-4xl',
                            !solved && 'text-ink/25',
                        )}
                    >
                        {solved ? word.article : '___'}
                    </span>
                    {word.german}
                </p>
                <Mascot
                    key={wrong.length}
                    mood={solved ? 'happy' : wrong.length > 0 ? 'oops' : 'idle'}
                    className="size-24 sm:size-32"
                />
            </div>
            <div className="grid grid-cols-3 gap-2 sm:gap-3">
                {articles.map((article, i) => (
                    <button
                        key={article}
                        type="button"
                        lang="de"
                        disabled={solved || wrong.includes(article)}
                        onClick={() => guess(article)}
                        className={cn(
                            articleTones[article],
                            'relative h-16 press rounded-2xl bg-tone font-display text-2xl font-extrabold text-ink [--edge:color-mix(in_oklab,var(--tone),black_28%)] hover:brightness-105 focus-visible:ring-3 focus-visible:ring-ink focus-visible:outline-none',
                            solved &&
                                (article === word.article
                                    ? 'bg-white'
                                    : 'opacity-40'),
                            wrong.includes(article) &&
                                !solved &&
                                'line-through opacity-40',
                        )}
                    >
                        {article}
                        <kbd
                            aria-hidden
                            className="absolute top-1.5 right-2.5 font-sans text-xs font-semibold opacity-60 max-md:hidden"
                        >
                            {i + 1}
                        </kbd>
                    </button>
                ))}
            </div>
            <div
                aria-live="polite"
                className="mt-5 flex min-h-11 flex-wrap items-center justify-between gap-3"
            >
                {solved ? (
                    <>
                        <p className="flex items-center gap-1 text-lg">
                            <span lang="de" className="font-bold">
                                {word.article} {word.german}
                            </span>
                            <SpeakButton
                                text={`${word.article} ${word.german}`}
                                className="text-ink"
                            />
                            {word.meaning}
                        </p>
                        <Button variant="ink" onClick={next}>
                            {t('Next word')}
                            <ArrowRight />
                        </Button>
                    </>
                ) : (
                    <p>
                        {wrong.length > 0
                            ? t('Not that one. Try another.')
                            : t('Pick der, die, or das.')}
                    </p>
                )}
            </div>
        </div>
    );
}
