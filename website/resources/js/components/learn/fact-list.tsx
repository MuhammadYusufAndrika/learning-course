import { useT } from '@/lib/i18n';
import { toneAt } from '@/lib/tones';
import { cn } from '@/lib/utils';

export type Fact = { label: string; value: string | number; note?: string };

/** Angka besar dengan keterangannya, masing-masing di atas garis berwarna. */
export default function FactList({
    facts,
    className,
}: {
    facts: Fact[];
    className?: string;
}) {
    const t = useT();

    return (
        <dl
            className={cn(
                'grid grid-cols-2 gap-x-5 gap-y-8 lg:grid-cols-4',
                className,
            )}
        >
            {facts.map(({ label, value, note }, i) => (
                <div
                    key={label}
                    className={cn(
                        toneAt(i),
                        'flex flex-col-reverse justify-end border-t-6 border-tone pt-3',
                    )}
                >
                    {note && (
                        <dd className="text-sm text-muted-foreground">
                            {note}
                        </dd>
                    )}
                    <dt className="text-muted-foreground">{t(label)}</dt>
                    <dd className="font-display text-3xl leading-tight font-extrabold tabular-nums">
                        {value}
                    </dd>
                </div>
            ))}
        </dl>
    );
}
