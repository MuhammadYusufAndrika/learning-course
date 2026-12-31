import { useState } from 'react';
import SpeakButton from '@/components/learn/speak-button';
import { useT } from '@/lib/i18n';
import { toneAt } from '@/lib/tones';
import { cn } from '@/lib/utils';

const pairs = [
    [
        ['schon', 'sudah'],
        ['schön', 'indah'],
    ],
    [
        ['drucken', 'mencetak'],
        ['drücken', 'menekan'],
    ],
    [
        ['zahlen', 'membayar'],
        ['zählen', 'menghitung'],
    ],
] as const;

/** Dua titik mengubah arti kata. Kartunya diketuk untuk memasang atau melepas titik itu. */
export default function UmlautDemo() {
    const t = useT();
    const [dotted, setDotted] = useState<number[]>([]);

    return (
        <ul className="grid gap-4 sm:grid-cols-3">
            {pairs.map((pair, i) => {
                const hasDots = dotted.includes(i);
                const [german, meaning] = pair[hasDots ? 1 : 0];

                return (
                    <li key={pair[0][0]} className={cn(toneAt(i), 'relative')}>
                        <button
                            type="button"
                            aria-pressed={hasDots}
                            onClick={() =>
                                setDotted(
                                    hasDots
                                        ? dotted.filter((item) => item !== i)
                                        : [...dotted, i],
                                )
                            }
                            className={cn(
                                'grid w-full press gap-1 rounded-3xl p-6 text-left focus-visible:ring-3 focus-visible:ring-ring focus-visible:outline-none',
                                hasDots
                                    ? 'bg-tone text-ink [--edge:color-mix(in_oklab,var(--tone),black_28%)]'
                                    : 'bg-tone-soft [--edge:var(--tone)]',
                            )}
                        >
                            <span
                                lang="de"
                                className="font-display text-4xl font-extrabold tracking-tight"
                            >
                                {german}
                            </span>
                            <span className="text-lg">{meaning}</span>
                            <span className="mt-3 text-sm font-semibold">
                                {hasDots
                                    ? t('Remove the dots')
                                    : t('Add two dots')}
                            </span>
                        </button>
                        <SpeakButton
                            text={german}
                            className="absolute top-4 right-4"
                        />
                    </li>
                );
            })}
        </ul>
    );
}
