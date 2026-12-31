import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { DayValue } from '@/types';

type Props = {
    days: DayValue[];
    format: (value: number) => string;
    /** Judul kolom nilai di tabel. */
    label: string;
    /** Puncak sumbu terkecil, supaya hari yang hampir kosong tidak tampak penuh. */
    minimumTop: number;
    target?: { value: number; label: string };
};

/** Angka bulat tepat di atas nilai tertinggi. Setengahnya juga bulat, supaya label sumbu mudah dibaca. */
function niceTop(value: number, minimum: number): number {
    if (value <= minimum) {
        return minimum;
    }

    const step = 10 ** Math.floor(Math.log10(value));

    return (
        ([1, 2, 4, 6, 8, 10].find((times) => times * step >= value) ?? 10) *
        step
    );
}

/** Satu nilai per hari. Nilai yang sama juga ada di tabel di bawahnya. */
export default function DayChart({
    days,
    format,
    label,
    minimumTop,
    target,
}: Props) {
    const t = useT();
    const { locale } = usePage().props;
    const [active, setActive] = useState<number | null>(null);
    const top = niceTop(
        Math.max(target?.value ?? 0, ...days.map((day) => day.value)),
        minimumTop,
    );
    const formatDay = (date: string) =>
        new Intl.DateTimeFormat(locale, {
            day: 'numeric',
            month: 'short',
            timeZone: 'UTC',
        }).format(new Date(`${date}T00:00:00Z`));
    const labelled = [0, Math.floor((days.length - 1) / 2), days.length - 1];

    return (
        <figure>
            {target && (
                <p className="mb-4 flex items-center gap-2 text-sm text-muted-foreground">
                    <span
                        aria-hidden
                        className="w-6 border-t border-dashed border-foreground/60"
                    />
                    {target.label}: {format(target.value)}
                </p>
            )}
            <div className="grid grid-cols-[auto_1fr] gap-x-3">
                <div
                    aria-hidden
                    className="flex h-52 flex-col justify-between text-right text-xs text-muted-foreground tabular-nums"
                >
                    {[top, top / 2, 0].map((tick) => (
                        <span key={tick} className="-my-2">
                            {format(tick)}
                        </span>
                    ))}
                </div>
                <div className="relative h-52">
                    {[0, 50, 100].map((position) => (
                        <div
                            key={position}
                            className="absolute inset-x-0 border-t"
                            style={{ top: `${position}%` }}
                        />
                    ))}
                    <div
                        className="absolute inset-0 flex"
                        onPointerLeave={() => setActive(null)}
                    >
                        {days.map((day, i) => (
                            <div
                                key={day.date}
                                className="flex h-full flex-1 items-end justify-center px-px"
                                onPointerEnter={() => setActive(i)}
                            >
                                <div
                                    className={cn(
                                        'w-full max-w-6 bg-primary',
                                        days.length > 31
                                            ? 'rounded-t-xs'
                                            : 'rounded-t',
                                        active !== null &&
                                            active !== i &&
                                            'opacity-40',
                                    )}
                                    style={{
                                        height: `${(Math.max(0, day.value) / top) * 100}%`,
                                    }}
                                />
                            </div>
                        ))}
                    </div>
                    {target && (
                        <div
                            aria-hidden
                            className="pointer-events-none absolute inset-x-0 border-t border-dashed border-foreground/60"
                            style={{ bottom: `${(target.value / top) * 100}%` }}
                        />
                    )}
                    {active !== null && (
                        <div
                            className="pointer-events-none absolute top-1 -translate-x-1/2 rounded-md border bg-popover px-2.5 py-1.5 text-center text-sm whitespace-nowrap text-popover-foreground shadow-sm"
                            style={{
                                // Tidak keluar dari tepi grafik pada hari pertama dan terakhir.
                                left: `clamp(3rem, ${((active + 0.5) / days.length) * 100}%, calc(100% - 3rem))`,
                            }}
                        >
                            <span className="block font-semibold tabular-nums">
                                {format(days[active].value)}
                            </span>
                            <span className="text-xs text-muted-foreground">
                                {formatDay(days[active].date)}
                            </span>
                        </div>
                    )}
                </div>
                <div
                    aria-hidden
                    className="col-start-2 mt-2 flex justify-between text-xs text-muted-foreground"
                >
                    {labelled.map((i) => (
                        <span key={i}>{formatDay(days[i].date)}</span>
                    ))}
                </div>
            </div>
            <details className="mt-4 text-sm">
                <summary className="w-fit cursor-pointer font-medium">
                    {t('Show as a table')}
                </summary>
                <table className="mt-2 w-full max-w-sm">
                    <thead className="text-left text-muted-foreground">
                        <tr>
                            <th className="py-1 font-medium">{t('Day')}</th>
                            <th className="py-1 text-right font-medium">
                                {label}
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {days.toReversed().map((day) => (
                            <tr key={day.date}>
                                <td className="py-1">{formatDay(day.date)}</td>
                                <td className="py-1 text-right tabular-nums">
                                    {format(day.value)}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </details>
        </figure>
    );
}
