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
                'h-2 overflow-hidden rounded-full bg-muted',
                className,
            )}
        >
            <div
                className="h-full rounded-full bg-primary"
                style={{ width: `${percent}%` }}
            />
        </div>
    );
}
