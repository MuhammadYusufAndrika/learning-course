import { Link } from '@inertiajs/react';
import { useT } from '@/lib/i18n';

type Props = {
    range: number;
    ranges: number[];
    href: (days: number) => string;
};

/** Pilihan rentang hari untuk seluruh halaman. */
export default function RangeNav({ range, ranges, href }: Props) {
    const t = useT();

    return (
        <nav aria-label={t('Period')} className="flex gap-1">
            {ranges.map((item) => (
                <Link
                    key={item}
                    href={href(item)}
                    preserveScroll
                    aria-current={item === range ? 'page' : undefined}
                    className="rounded-md px-3 py-1.5 text-sm font-medium text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-[current]:bg-accent aria-[current]:text-accent-foreground"
                >
                    {t(':count days', { count: item })}
                </Link>
            ))}
        </nav>
    );
}
