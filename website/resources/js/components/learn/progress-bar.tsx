import { cn } from '@/lib/utils';

export default function ProgressBar({
    percent,
    label,
    className,
}: {
    percent: number;
    label: string;
    className?: string;
}) {
    return (
        <div
            role="progressbar"
            aria-label={label}
            aria-valuenow={percent}
            aria-valuemin={0}
            aria-valuemax={100}
            className={cn(
                'h-3 overflow-hidden rounded-full bg-tone-soft [--fill:color-mix(in_oklab,var(--tone)_72%,var(--tone-strong))]',
                className,
            )}
        >
            <div
                className="h-full rounded-full bg-(--fill) transition-[width] duration-700 ease-out"
                style={{ width: `${percent}%` }}
            />
        </div>
    );
}
