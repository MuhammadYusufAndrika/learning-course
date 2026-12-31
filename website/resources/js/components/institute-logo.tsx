import { cn } from '@/lib/utils';

/** Logo lengkap Blickpunkt Institute. Tulisannya hitam, jadi di mode gelap diberi alas putih. */
export default function InstituteLogo({ className }: { className?: string }) {
    return (
        <img
            src="/brand/bpi-logo.svg"
            alt="Blickpunkt Institute (BPI)"
            width={316}
            height={85}
            className={cn(
                'h-10 w-auto dark:rounded-lg dark:bg-white dark:p-1',
                className,
            )}
        />
    );
}
