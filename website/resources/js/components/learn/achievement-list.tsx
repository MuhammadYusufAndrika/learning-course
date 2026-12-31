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
        <ul className="grid gap-x-10 gap-y-6 sm:grid-cols-2">
            {achievements.map((item) => {
                const Icon = icons[item.icon] ?? Trophy;
                const isEarned = item.earned_at !== null;

                return (
                    <li key={item.id} className="flex gap-4">
                        <span
                            className={cn(
                                'flex size-12 shrink-0 items-center justify-center rounded-full',
                                isEarned
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-muted text-muted-foreground',
                            )}
                        >
                            <Icon className="size-6" aria-hidden />
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="flex items-baseline justify-between gap-3">
                                <span className="font-medium">{item.name}</span>
                                {item.xp > 0 && (
                                    <span className="shrink-0 text-sm text-muted-foreground tabular-nums">
                                        +{number(item.xp)} XP
                                    </span>
                                )}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {item.description}
                            </p>
                            {isEarned ? (
                                <p className="mt-1 text-sm">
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
