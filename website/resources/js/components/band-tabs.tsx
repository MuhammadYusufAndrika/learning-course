import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';

type Tab = {
    title: string;
    href: InertiaLinkProps['href'];
    isActive: boolean;
};

/** Perpindahan halaman di dalam kepala berwarna. */
export default function BandTabs({
    label,
    tabs,
}: {
    label: string;
    tabs: Tab[];
}) {
    return (
        <nav aria-label={label} className="-ml-1 flex flex-wrap gap-1">
            {tabs.map(({ title, href, isActive }) => (
                <Link
                    key={title}
                    href={href}
                    aria-current={isActive ? 'page' : undefined}
                    className="rounded-xl px-4 py-2 font-display text-lg font-semibold transition-colors hover:bg-white/40 focus-visible:ring-2 focus-visible:ring-ink focus-visible:outline-none aria-[current]:bg-white"
                >
                    {title}
                </Link>
            ))}
        </nav>
    );
}
