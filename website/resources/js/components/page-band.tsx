import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import Mascot from '@/components/mascot';
import type { Mood } from '@/components/mascot';
import { cn } from '@/lib/utils';

/** Kepala halaman selebar layar, dengan warna bagian yang sedang dibuka. */
export default function PageBand({
    title,
    description,
    back,
    actions,
    mood,
    className,
    children,
}: {
    title: React.ReactNode;
    description?: React.ReactNode;
    back?: { href: InertiaLinkProps['href']; label: React.ReactNode };
    actions?: React.ReactNode;
    /** Maskot mengintip dari tepi bawah. */
    mood?: Mood;
    className?: string;
    children?: React.ReactNode;
}) {
    return (
        <header className={cn('band -mt-px pt-8 pb-9', className)}>
            <div className={cn('min-w-0', mood && 'sm:pr-44')}>
                {back && (
                    <Link
                        href={back.href}
                        className="mb-3 inline-flex items-center gap-1.5 rounded-lg font-semibold underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-ink focus-visible:outline-none"
                    >
                        <ArrowLeft className="size-4" aria-hidden />
                        {back.label}
                    </Link>
                )}
                <h1 className="text-3xl leading-tight font-extrabold tracking-tight sm:text-4xl">
                    {title}
                </h1>
                {description && (
                    <div className="mt-2 max-w-prose text-lg">
                        {description}
                    </div>
                )}
                {actions && (
                    <div className="mt-5 flex flex-wrap items-center gap-3">
                        {actions}
                    </div>
                )}
                {children}
            </div>
            {mood && (
                <div className="absolute right-2 bottom-0 h-29 overflow-hidden max-sm:hidden">
                    <Mascot mood={mood} className="size-36" />
                </div>
            )}
        </header>
    );
}
