import { Star } from 'lucide-react';
import ProgressBar from '@/components/learn/progress-bar';
import { useNumber, useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Rewards } from '@/types';

/** Tingkat XP sekarang dan jaraknya ke tingkat berikutnya. */
export default function XpBar({
    rewards,
    className,
}: {
    rewards: Rewards;
    className?: string;
}) {
    const t = useT();
    const number = useNumber();
    const { xp, xp_level: level, level_starts_at: from } = rewards;
    const span = rewards.next_level_at - from;

    return (
        <div className={cn('flex min-w-0 items-center gap-4', className)}>
            <span className="relative grid size-16 shrink-0 place-items-center">
                <Star
                    aria-hidden
                    className="absolute inset-0 size-full fill-tone stroke-tone"
                    strokeWidth="2"
                />
                <span className="relative font-display text-xl font-extrabold text-ink tabular-nums">
                    {level}
                </span>
            </span>
            <div className="min-w-0 flex-1">
                <p className="flex flex-wrap items-baseline justify-between gap-x-4">
                    <span className="font-display text-lg font-bold">
                        {t('XP level :level', { level })}
                    </span>
                    <span className="tabular-nums">
                        {t(':count XP', { count: number(xp) })}
                        {rewards.xp_today > 0 && (
                            <span className="font-semibold text-tone-strong">
                                {' '}
                                {t('(:count today)', {
                                    count: `+${number(rewards.xp_today)}`,
                                })}
                            </span>
                        )}
                    </span>
                </p>
                <ProgressBar
                    percent={Math.floor(((xp - from) / span) * 100)}
                    label={t('XP level :level', { level })}
                    className="mt-1.5"
                />
                <p className="mt-1.5 text-sm text-muted-foreground">
                    {t(':count XP to level :level', {
                        count: number(rewards.next_level_at - xp),
                        level: level + 1,
                    })}
                </p>
            </div>
        </div>
    );
}
