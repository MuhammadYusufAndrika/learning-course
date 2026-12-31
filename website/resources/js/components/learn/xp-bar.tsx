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
        <div className={cn('min-w-0', className)}>
            <p className="flex flex-wrap items-baseline justify-between gap-x-4">
                <span className="font-medium">
                    {t('XP level :level', { level })}
                </span>
                <span className="text-sm tabular-nums">
                    {t(':count XP', { count: number(xp) })}
                    {rewards.xp_today > 0 && (
                        <span className="text-muted-foreground">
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
                className="mt-2"
            />
            <p className="mt-1 text-sm text-muted-foreground">
                {t(':count XP to level :level', {
                    count: number(rewards.next_level_at - xp),
                    level: level + 1,
                })}
            </p>
        </div>
    );
}
