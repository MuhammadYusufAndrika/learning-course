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
        <nav aria-label={t('Period')} className="flex flex-wrap gap-2">
            {ranges.map((item) => (
                <Link
                    key={item}
                    href={href(item)}
                    preserveScroll
                    aria-current={item === range ? 'page' : undefined}
                    className="rounded-xl bg-muted px-4 py-2 font-display font-semibold hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-[current]:bg-primary aria-[current]:text-primary-foreground"
                >
                    {t(':count days', { count: item })}
                </Link>
            ))}
        </nav>
    );
}
