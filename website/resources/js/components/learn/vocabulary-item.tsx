import { useHttp } from '@inertiajs/react';
import { Bookmark, Heart } from 'lucide-react';
import { useState } from 'react';
import GermanWord from '@/components/learn/german-word';
import SpeakButton from '@/components/learn/speak-button';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { partsOfSpeech } from '@/lib/labels';
import { cn } from '@/lib/utils';
import { saved } from '@/routes/learn/vocabulary';
import type { Vocabulary } from '@/types';

export default function VocabularyItem({ word }: { word: Vocabulary }) {
    const t = useT();

    return (
        <li className="grid grid-cols-[1fr_auto] gap-x-2 border-b py-3">
            <div className="min-w-0">
                <p className="flex flex-wrap items-center gap-x-2">
                    <GermanWord
                        german={word.german}
                        article={word.article}
                        className="text-lg"
                    />
                    {word.plural && (
                        <span
                            lang="de"
                            className="text-sm text-muted-foreground"
                        >
                            {t('pl. :word', { word: word.plural })}
                        </span>
                    )}
                    <SpeakButton
                        text={[word.article, word.german]
                            .filter(Boolean)
                            .join(' ')}
                        audioUrl={word.audio_url}
                    />
                </p>
                <p>
                    {word.translation_id}{' '}
                    <span className="text-sm text-muted-foreground">
                        {t(partsOfSpeech[word.part_of_speech] ?? '')}
                    </span>
                </p>
                {word.example_de && (
                    <p className="mt-1 text-sm">
                        <span lang="de">{word.example_de}</span>{' '}
                        <span className="text-muted-foreground">
                            {word.example_id}
                        </span>
                    </p>
                )}
            </div>
            <VocabularyMarks word={word} />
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
