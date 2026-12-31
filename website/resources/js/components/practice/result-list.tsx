import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { useT } from '@/lib/i18n';

/** Hasil pengerjaan sebelumnya, masing-masing menuju pembahasannya. */
export default function ResultList({
    items,
}: {
    items: {
        id: string;
        href: InertiaLinkProps['href'];
        title: string;
        detail?: string;
        score: string;
    }[];
}) {
    const t = useT();

    return (
        <section className="max-w-2xl">
            <h2 className="mb-4 text-2xl font-extrabold tracking-tight">
                {t('Earlier results')}
            </h2>
            <ul className="divide-y-2 border-y-2">
                {items.map((item) => (
                    <li key={item.id}>
                        <Link
                            href={item.href}
                            className="group flex items-center gap-4 rounded-lg px-2 py-3.5 hover:bg-tone-soft focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <span className="min-w-0 flex-1">
                                <span className="font-semibold">
                                    {item.title}
                                </span>
                                {item.detail && (
                                    <span className="ml-3 text-sm text-muted-foreground">
                                        {item.detail}
                                    </span>
                                )}
                            </span>
                            <span className="font-display text-lg font-bold tabular-nums">
                                {item.score}
                            </span>
                            <ChevronRight
                                className="size-5 text-muted-foreground transition-transform group-hover:translate-x-1"
                                aria-hidden
                            />
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}
