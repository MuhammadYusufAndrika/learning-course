import { Link } from '@inertiajs/react';
import { useState } from 'react';
import Mascot from '@/components/mascot';
import { levelTone } from '@/lib/tones';
import { cn } from '@/lib/utils';
import { levels as levelsRoute } from '@/routes';
import type { Level } from '@/types';

const stepHeight = (i: number) => `${9.5 + i * 2.25}rem`;

/** Enam level sebagai anak tangga. Maskot melompat ke anak tangga yang ditunjuk. */
export default function LevelStairs({ levels }: { levels: Level[] }) {
    const [at, setAt] = useState(0);

    return (
        <div className="relative md:pt-24">
            <div
                aria-hidden
                className="absolute transition-[left,bottom] duration-500 ease-[cubic-bezier(0.34,1.56,0.64,1)] max-md:hidden"
                style={{
                    left: `calc((100% + 0.75rem) / ${levels.length} * ${at} + (100% + 0.75rem) / ${levels.length * 2} - 0.375rem - 2.5rem)`,
                    bottom: stepHeight(at),
                }}
            >
                <Mascot key={at} mood="happy" className="size-20" />
            </div>
            <ol className="grid gap-3 md:auto-cols-fr md:grid-flow-col md:items-end">
                {levels.map((level, i) => (
                    <li
                        key={level.code}
                        className="md:h-(--step)"
                        style={
                            { '--step': stepHeight(i) } as React.CSSProperties
                        }
                    >
                        <Link
                            href={`${levelsRoute.url()}#${level.code}`}
                            onPointerEnter={() => setAt(i)}
                            onFocus={() => setAt(i)}
                            className={cn(
                                levelTone(level.code),
                                'flex h-full items-center gap-4 rounded-2xl bg-tone p-4 text-ink hover:brightness-105 focus-visible:ring-3 focus-visible:ring-ink focus-visible:outline-none md:flex-col md:items-start md:gap-1 md:rounded-b-none',
                            )}
                        >
                            <span className="font-display text-4xl font-extrabold tracking-tight md:text-5xl">
                                {level.code}
                            </span>
                            <span className="leading-snug font-medium">
                                {level.focus}
                            </span>
                        </Link>
                    </li>
                ))}
            </ol>
        </div>
    );
}
