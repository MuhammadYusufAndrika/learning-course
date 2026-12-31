import { Link } from '@inertiajs/react';
import { useT } from '@/lib/i18n';
import { analytics, progress } from '@/routes/learn';

/** Judul halaman Progres dan perpindahan ke Analitik. */
export default function ProgressTabs({
    active,
}: {
    active: 'progress' | 'analytics';
}) {
    const t = useT();
    const tabs = [
        ['progress', 'Progress', progress()],
        ['analytics', 'Analytics', analytics()],
    ] as const;

    return (
        <nav
            aria-label={t('Progress')}
            className="flex gap-6 border-b text-lg font-semibold"
        >
            {tabs.map(([key, title, href]) => {
                const Text = key === active ? 'h1' : 'span';

                return (
                    <Link
                        key={key}
                        href={href}
                        aria-current={key === active ? 'page' : undefined}
                        className="-mb-px border-b-2 border-transparent pb-3 text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-[current]:border-primary aria-[current]:text-foreground"
                    >
                        <Text>{t(title)}</Text>
                    </Link>
                );
            })}
        </nav>
    );
}
