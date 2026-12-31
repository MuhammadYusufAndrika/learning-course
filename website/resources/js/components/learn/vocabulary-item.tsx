import { useHttp } from '@inertiajs/react';
import { Bookmark, Heart } from 'lucide-react';
import { useState } from 'react';
import GermanWord from '@/components/learn/german-word';
import SpeakButton from '@/components/learn/speak-button';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { partsOfSpeech } from '@/lib/labels';
import { articleTones } from '@/lib/tones';
import { cn } from '@/lib/utils';
import { saved } from '@/routes/learn/vocabulary';
import type { Vocabulary } from '@/types';

/** Kartu kata dengan warna artikelnya. Jika `isHidden`, artinya muncul setelah kartu diketuk. */
export default function VocabularyItem({
    word,
    isHidden = false,
}: {
    word: Vocabulary;
    isHidden?: boolean;
}) {
    const t = useT();
    const [isRevealed, setIsRevealed] = useState(false);

    return (
        <li
            className={cn(
                word.article ? articleTones[word.article] : 'tone-lilac',
                'flex flex-col rounded-2xl bg-tone-soft p-4',
            )}
        >
            <div className="flex items-start justify-between gap-2">
                <p className="min-w-0 pt-1">
                    <GermanWord
                        german={word.german}
                        article={word.article}
                        className="text-xl leading-tight"
                    />
                    {word.plural && (
                        <span
                            lang="de"
                            className="block text-sm text-muted-foreground"
                        >
                            {t('pl. :word', { word: word.plural })}
                        </span>
                    )}
                </p>
                <div className="-mt-0.5 -mr-1.5 flex shrink-0">
                    <SpeakButton
                        text={[word.article, word.german]
                            .filter(Boolean)
                            .join(' ')}
                        audioUrl={word.audio_url}
                    />
                    <VocabularyMarks word={word} />
                </div>
            </div>
            {isHidden && !isRevealed ? (
                <button
                    type="button"
                    onClick={() => setIsRevealed(true)}
                    className="mt-3 flex-1 rounded-xl border-2 border-dashed border-tone-strong/50 px-3 py-2 text-left font-semibold text-tone-strong hover:bg-background focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    {t('Show the meaning')}
                </button>
            ) : (
                <div className="mt-2">
                    <p className="text-lg">
                        {word.translation_id}{' '}
                        <span className="text-sm text-muted-foreground">
                            {t(partsOfSpeech[word.part_of_speech] ?? '')}
                        </span>
                    </p>
                    {word.example_de && (
                        <p className="mt-1.5 text-sm">
                            <span lang="de" className="font-medium">
                                {word.example_de}
                            </span>{' '}
                            <span className="text-muted-foreground">
                                {word.example_id}
                            </span>
                        </p>
                    )}
                </div>
            )}
        </li>
    );
}

/** Tombol simpan dan favorit. Tampilan berubah dulu, lalu dikembalikan jika gagal. */
export function VocabularyMarks({ word }: { word: Vocabulary }) {
    const t = useT();
    const [state, setState] = useState({
        is_saved: word.is_saved,
        is_favorite: word.is_favorite,
    });
    const http = useHttp<Partial<typeof state>>({});

    const toggle = (key: keyof typeof state) => {
        const previous = state;
        const change = { [key]: !state[key] };
        setState({ ...state, ...change });
        http.transform(() => change);
        http.put(saved.url(word.id)).catch(() => setState(previous));
    };

    return (
        <div className="flex">
            <Button
                type="button"
                variant="ghost"
                size="icon"
                className="size-9 rounded-full"
                aria-pressed={state.is_saved}
                aria-label={t('Save for review')}
                title={t('Save for review')}
                onClick={() => toggle('is_saved')}
            >
                <Bookmark
                    className={cn(
                        state.is_saved && 'fill-primary text-primary',
                    )}
                />
            </Button>
            <Button
                type="button"
                variant="ghost"
                size="icon"
                className="size-9 rounded-full"
                aria-pressed={state.is_favorite}
                aria-label={t('Favourite')}
                title={t('Favourite')}
                onClick={() => toggle('is_favorite')}
            >
                <Heart
                    className={cn(state.is_favorite && 'fill-die text-die')}
                />
            </Button>
        </div>
    );
}
