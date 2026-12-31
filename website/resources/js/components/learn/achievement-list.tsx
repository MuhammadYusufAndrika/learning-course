import {
    BookOpen,
    CircleCheckBig,
    Flame,
    GraduationCap,
    Languages,
    MessageCircle,
    Pencil,
    SpellCheck,
    Trophy,
} from 'lucide-react';
import ProgressBar from '@/components/learn/progress-bar';
import { useFormatDay, useNumber, useT } from '@/lib/i18n';
import { toneAt } from '@/lib/tones';
import { cn } from '@/lib/utils';
import type { Achievement } from '@/types';

/** Nama gambar sama dengan `AchievementIcon` di server. */
const icons = {
    book: BookOpen,
    speech: MessageCircle,
    flame: Flame,
    words: SpellCheck,
    grammar: Languages,
    pencil: Pencil,
    check: CircleCheckBig,
    graduation: GraduationCap,
    trophy: Trophy,
};

export default function AchievementList({
    achievements,
}: {
    achievements: Achievement[];
}) {
    const t = useT();
    const number = useNumber();
    const formatDay = useFormatDay();

    return (
        <ul className="grid gap-x-10 gap-y-7 sm:grid-cols-2">
            {achievements.map((item, i) => {
                const Icon = icons[item.icon] ?? Trophy;
                const isEarned = item.earned_at !== null;

                return (
                    <li key={item.id} className={cn(toneAt(i), 'flex gap-4')}>
                        <span
                            className={cn(
                                'relative grid size-18 shrink-0 place-items-center',
                                isEarned
                                    ? 'text-ink hover:animate-[wobble_350ms_ease-in-out_1]'
                                    : 'text-muted-foreground',
                            )}
                        >
                            <svg
                                viewBox="0 0 72 72"
                                aria-hidden
                                className={cn(
                                    'absolute inset-0',
                                    isEarned ? 'fill-tone' : 'fill-muted',
                                )}
                            >
                                {/* Lencana bergerigi, seperti stempel guru. */}
                                <path d="M36 2l7.2 6.6 9.5-2.1 3 9.3 9.3 3-2.1 9.5L69.5 36l-6.6 7.7 2.1 9.5-9.3 3-3 9.3-9.5-2.1L36 70l-7.2-6.6-9.5 2.1-3-9.3-9.3-3 2.1-9.5L2.5 36l6.6-7.7-2.1-9.5 9.3-3 3-9.3 9.5 2.1z" />
                            </svg>
                            <Icon className="relative size-8" aria-hidden />
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="flex items-baseline justify-between gap-3">
                                <span className="font-display text-lg font-bold">
                                    {item.name}
                                </span>
                                {item.xp > 0 && (
                                    <span className="shrink-0 font-semibold text-tone-strong tabular-nums">
                                        +{number(item.xp)} XP
                                    </span>
                                )}
                            </p>
                            <p className="text-muted-foreground">
                                {item.description}
                            </p>
                            {isEarned ? (
                                <p className="mt-1 text-sm font-medium">
                                    {t('Earned on :date', {
                                        date: formatDay(item.earned_at),
                                    })}
                                </p>
                            ) : (
                                <div className="mt-2 flex items-center gap-3 text-sm tabular-nums">
                                    <ProgressBar
                                        percent={Math.floor(
                                            (item.current / item.target) * 100,
                                        )}
                                        label={item.name}
                                        className="flex-1"
                                    />
                                    {number(item.current)}/{number(item.target)}
                                </div>
                            )}
                        </div>
                    </li>
                );
            })}
        </ul>
    );
}
