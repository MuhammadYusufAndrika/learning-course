import { Head, Link, useHttp } from '@inertiajs/react';
import { useState } from 'react';
import GermanWord from '@/components/learn/german-word';
import ProgressBar from '@/components/learn/progress-bar';
import SpeakButton from '@/components/learn/speak-button';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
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
        <div className="mx-auto grid max-w-xl gap-6">
            <Head title={title} />
            <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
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
                        <span className="text-sm text-muted-foreground tabular-nums">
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
                <div className="grid gap-4 rounded-2xl border p-8">
                    <p className="text-lg">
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
                    <div className="flex flex-wrap gap-2">
                        <Button asChild>
                            <Link href={index()}>
                                {t('Back to vocabulary')}
                            </Link>
                        </Button>
                        {cards.length > 0 && (
                            <Button variant="outline" asChild>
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

    const answer = (correct: boolean) => {
        http.transform(() => ({ correct }));
        void http
            .post(review.url(card.id), { onSuccess: () => onDone(correct) })
            .catch(() => {});
    };

    return (
        <>
            <div className="grid min-h-64 content-center justify-items-center gap-3 rounded-2xl border p-8 text-center">
                <p className="text-2xl">{card.translation_id}</p>
                {open && (
                    <>
                        <p className="flex items-center gap-1 text-3xl">
                            <GermanWord
                                german={card.german}
                                article={card.article}
                            />
                            <SpeakButton
                                text={[card.article, card.german]
                                    .filter(Boolean)
                                    .join(' ')}
                                audioUrl={card.audio_url}
                            />
                        </p>
                        {card.example_de && (
                            <p className="text-muted-foreground">
                                <span lang="de">{card.example_de}</span>
                                <br />
                                {card.example_id}
                            </p>
                        )}
                    </>
                )}
            </div>
            {http.hasErrors && (
                <p role="alert" className="text-sm text-die">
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
                        {t('Not yet')}
                    </Button>
                    <Button
                        size="lg"
                        disabled={http.processing}
                        onClick={() => answer(true)}
                    >
                        {t('I knew it')}
                    </Button>
                </div>
            ) : (
                <Button size="lg" onClick={() => setOpen(true)}>
                    {t('Show the German word')}
                </Button>
            )}
        </>
    );
}
