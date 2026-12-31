import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** Kartu menuju latihan atau tes. Nilai terbaik tampil sebagai lencana. */
export default function PracticeLink({
    href,
    icon: Icon,
    title,
    detail,
    best,
    isPassed = false,
    isLocked,
}: {
    href: InertiaLinkProps['href'];
    icon: LucideIcon;
    title: string;
    detail: string;
    best: number | null;
    isPassed?: boolean;
    isLocked: boolean;
}) {
    const t = useT();

    return (
        <Link
            href={href}
            className="flex press items-center gap-4 rounded-2xl border-2 bg-card p-3 pr-4 hover:border-tone-strong hover:[--edge:var(--tone-strong)] focus-visible:ring-3 focus-visible:ring-ring focus-visible:outline-none"
        >
            <span
                className={cn(
                    'grid size-12 shrink-0 place-items-center rounded-xl bg-tone text-ink',
                    isLocked && 'bg-muted text-muted-foreground',
                )}
            >
                {isLocked ? (
                    <Lock className="size-5" aria-label={t('Paid plan')} />
                ) : (
                    <Icon className="size-6" aria-hidden />
                )}
            </span>
            <span className="min-w-0 flex-1">
                <span className="block font-display text-lg leading-snug font-semibold">
                    {title}
                </span>
                <span className="block text-sm text-muted-foreground">
                    {detail}
                </span>
            </span>
            {best !== null && (
                <span
                    className={cn(
                        'shrink-0 rounded-lg px-2.5 py-1 font-display font-bold tabular-nums',
                        isPassed || best >= 80
                            ? 'bg-mint-soft text-mint-strong'
                            : 'bg-sun-soft text-sun-strong',
                    )}
                    title={t('Best score')}
                >
                    <span className="sr-only">{t('Best score')}: </span>
                    {best}%
                </span>
            )}
        </Link>
    );
}
