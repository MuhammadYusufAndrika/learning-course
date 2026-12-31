import { Head, Link, useHttp } from '@inertiajs/react';
import { Check, RotateCcw, X } from 'lucide-react';
import { useEffect, useEffectEvent, useState } from 'react';
import ProgressBar from '@/components/learn/progress-bar';
import SpeakButton from '@/components/learn/speak-button';
import LetterRain from '@/components/letter-rain';
import Mascot from '@/components/mascot';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { articleTones } from '@/lib/tones';
import { cn } from '@/lib/utils';
import { cards as cardsRoute, index, review } from '@/routes/learn/vocabulary';
import type { Vocabulary } from '@/types';

export default function Cards({
    mode,
    cards,
}: {
    mode: 'review' | 'practice';
    cards: Vocabulary[];
}) {
    const t = useT();
    const [position, setPosition] = useState(0);
    const [known, setKnown] = useState(0);
    const card = cards[position];
    const title = mode === 'review' ? t('Review words') : t('Random practice');

    return (
        <div className="mx-auto grid max-w-xl gap-6 pt-8">
            <Head title={title} />
            <h1 className="text-3xl font-extrabold tracking-tight">{title}</h1>
            {card ? (
                <>
                    <div className="flex items-center gap-3">
                        <ProgressBar
                            percent={Math.round(
                                (position / cards.length) * 100,
                            )}
                            label={title}
                            className="flex-1"
                        />
                        <span className="font-semibold tabular-nums">
                            {position + 1} / {cards.length}
                        </span>
                    </div>
                    <Card
                        key={card.id}
                        card={card}
                        onDone={(correct) => {
                            setKnown(known + (correct ? 1 : 0));
                            setPosition(position + 1);
                        }}
                    />
                </>
            ) : (
                <div className="grid justify-items-center gap-5 rounded-[2rem] bg-tone p-8 text-center text-ink">
                    {cards.length > 0 && <LetterRain />}
                    <Mascot
                        mood={cards.length > 0 ? 'happy' : 'think'}
                        className="size-32"
                    />
                    <p className="text-xl font-semibold text-balance">
                        {cards.length > 0
                            ? t('Done. You knew :known of :total words.', {
                                  known,
                                  total: cards.length,
                              })
                            : mode === 'review'
                              ? t(
                                    'No words are due right now. Finish a lesson or save words to fill this list.',
                                )
                              : t(
                                    'Finish a lesson first, then practise its words here.',
                                )}
                    </p>
                    <div className="flex flex-wrap justify-center gap-3">
                        <Button variant="ink" asChild>
                            <Link href={index()}>
                                {t('Back to vocabulary')}
                            </Link>
                        </Button>
                        {cards.length > 0 && (
                            <Button variant="paper" asChild>
                                <Link
                                    href={cardsRoute({
                                        query: { mode: 'practice' },
                                    })}
                                >
                                    {t('Random practice')}
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}

/** Artinya tampil dulu, supaya siswa mengingat kata Jerman beserta artikelnya. */
function Card({
    card,
    onDone,
}: {
    card: Vocabulary;
    onDone: (correct: boolean) => void;
}) {
    const t = useT();
    const [open, setOpen] = useState(false);
    const http = useHttp({ correct: false });
    const word = [card.article, card.german].filter(Boolean).join(' ');

    const answer = (correct: boolean) => {
        http.transform(() => ({ correct }));
        void http
            .post(review.url(card.id), { onSuccess: () => onDone(correct) })
            .catch(() => {});
    };

    const onKey = useEffectEvent((event: KeyboardEvent) => {
        if (event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }

        if (!open) {
            if (
                event.key === ' ' &&
                !(event.target as HTMLElement).closest('button, a')
            ) {
                event.preventDefault();
                setOpen(true);
            }
        } else if (!http.processing && event.key === 'ArrowLeft') {
            answer(false);
        } else if (!http.processing && event.key === 'ArrowRight') {
            answer(true);
        }
    });

    useEffect(() => {
        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    const face =
        'col-start-1 row-start-1 grid content-center justify-items-center gap-3 rounded-[2rem] p-8 text-center backface-hidden';

    return (
        <>
            <div className="animate-in duration-300 slide-in-from-right-10 fade-in perspective-distant">
                <div
                    className={cn(
                        card.article
                            ? articleTones[card.article]
                            : 'tone-lilac',
                        'grid min-h-80 transition-transform duration-500 transform-3d',
                        open && 'rotate-y-180',
                    )}
                >
                    <button
                        type="button"
                        aria-hidden={open}
                        disabled={open}
                        onClick={() => setOpen(true)}
                        className={cn(
                            face,
                            'border-3 border-dashed border-tone-strong/40 bg-card hover:border-tone-strong focus-visible:ring-3 focus-visible:ring-ring focus-visible:outline-none',
                        )}
                    >
                        <span className="font-display text-4xl leading-tight font-extrabold text-balance">
                            {card.translation_id}
                        </span>
                        <span className="flex items-center gap-2 text-muted-foreground">
                            <RotateCcw className="size-4" aria-hidden />
                            {t('Say it in German, then flip the card')}
                        </span>
                    </button>
                    <div
                        aria-hidden={!open}
                        aria-live="polite"
                        className={cn(face, 'rotate-y-180 bg-tone text-ink')}
                    >
                        {open && (
                            <>
                                <p
                                    lang="de"
                                    className="font-display text-4xl leading-tight font-extrabold sm:text-5xl"
                                >
                                    {word}
                                </p>
                                <SpeakButton
                                    text={word}
                                    audioUrl={card.audio_url}
                                    className="size-12 bg-white/60 text-ink hover:bg-white [&_svg]:size-6!"
                                />
                                {card.example_de && (
                                    <p className="text-lg">
                                        <span
                                            lang="de"
                                            className="font-semibold"
                                        >
                                            {card.example_de}
                                        </span>
                                        <br />
                                        {card.example_id}
                                    </p>
                                )}
                            </>
                        )}
                    </div>
                </div>
            </div>
            {http.hasErrors && (
                <p role="alert" className="font-medium text-die">
                    {t('Not saved. Check your connection and try again.')}
                </p>
            )}
            {open ? (
                <div className="grid grid-cols-2 gap-3">
                    <Button
                        size="lg"
                        variant="outline"
                        disabled={http.processing}
                        onClick={() => answer(false)}
                    >
                        <X />
                        {t('Not yet')}
                    </Button>
                    <Button
                        size="lg"
                        disabled={http.processing}
                        onClick={() => answer(true)}
                    >
                        <Check />
                        {t('I knew it')}
                    </Button>
                </div>
            ) : (
                <Button size="lg" onClick={() => setOpen(true)}>
                    {t('Flip the card')}
                </Button>
            )}
            <p className="text-center text-sm text-muted-foreground max-lg:hidden">
                {open
                    ? t('Keyboard: ← not yet, → I knew it')
                    : t('Keyboard: press space to flip')}
            </p>
        </>
    );
}
