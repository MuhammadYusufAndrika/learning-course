import { Link } from '@inertiajs/react';
import ProgressBar from '@/components/learn/progress-bar';

export type ScoreRow = {
    key: string;
    label: string;
    percent: number;
    value: string;
    note?: string;
    href?: string;
};

/** Batang mendatar dengan nilainya di samping, untuk membandingkan beberapa hal. */
export default function ScoreRows({ rows }: { rows: ScoreRow[] }) {
    return (
        <ul className="grid gap-4">
            {rows.map((row) => (
                <li
                    key={row.key}
                    className="grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-1.5 sm:grid-cols-[14rem_1fr_7rem]"
                >
                    <span className="min-w-0">
                        {row.href ? (
                            <Link
                                href={row.href}
                                className="font-semibold text-primary underline-offset-4 hover:underline"
                            >
                                {row.label}
                            </Link>
                        ) : (
                            <span className="font-medium">{row.label}</span>
                        )}
                    </span>
                    <span className="text-right sm:order-last sm:text-left">
                        <span className="font-display text-lg font-bold tabular-nums">
                            {row.value}
                        </span>
                        {row.note && (
                            <span className="text-muted-foreground">
                                {' '}
                                {row.note}
                            </span>
                        )}
                    </span>
                    <ProgressBar
                        percent={row.percent}
                        label={row.label}
                        className="max-sm:col-span-2"
                    />
                </li>
            ))}
        </ul>
    );
}
