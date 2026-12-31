import { useState } from 'react';
import GermanWord from '@/components/learn/german-word';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const words = [
    { german: 'Haus', article: 'das', meaning: 'rumah' },
    { german: 'Tisch', article: 'der', meaning: 'meja' },
    { german: 'Lampe', article: 'die', meaning: 'lampu' },
    { german: 'Buch', article: 'das', meaning: 'buku' },
    { german: 'Stadt', article: 'die', meaning: 'kota' },
    { german: 'Schlüssel', article: 'der', meaning: 'kunci' },
];

/** Contoh soal yang langsung bisa dicoba di halaman depan. */
export default function ArticleDemo() {
    const t = useT();
    const [index, setIndex] = useState(0);
    const [choice, setChoice] = useState<string | null>(null);
    const word = words[index % words.length];

    return (
        <div className="rounded-2xl border p-6">
            <p className="text-sm text-muted-foreground">
                {t('Try one: which article is right?')}
            </p>
            <p className="mt-6 mb-8 text-4xl sm:text-5xl">
                <GermanWord
                    german={word.german}
                    article={choice === null ? null : word.article}
                />
            </p>
            <div className="flex gap-2">
                {['der', 'die', 'das'].map((article) => (
                    <Button
                        key={article}
                        size="lg"
                        lang="de"
                        variant="outline"
                        className={cn(
                            'flex-1 text-base disabled:opacity-100',
                            choice !== null &&
                                article === word.article &&
                                'border-primary bg-accent',
                            choice !== null &&
                                article !== word.article &&
                                'text-muted-foreground',
                        )}
                        disabled={choice !== null}
                        onClick={() => setChoice(article)}
                    >
                        {article}
                    </Button>
                ))}
            </div>
            <div
                aria-live="polite"
                className="mt-4 flex min-h-9 items-center justify-between gap-3"
            >
                {choice !== null && (
                    <>
                        <p>
                            {choice === word.article
                                ? t('Right.')
                                : t('Not yet.')}{' '}
                            <span lang="de">
                                {word.article} {word.german}
                            </span>
                            {' = '}
                            {word.meaning}
                        </p>
                        <Button
                            size="sm"
                            variant="ghost"
                            onClick={() => {
                                setChoice(null);
                                setIndex(index + 1);
                            }}
                        >
                            {t('Next word')}
                        </Button>
                    </>
                )}
            </div>
        </div>
    );
}
