import { cn } from '@/lib/utils';

const colors: Record<string, string> = {
    der: 'text-der',
    die: 'text-die',
    das: 'text-das',
};

/** Kata dengan artikelnya. Warna artikel membantu mengingat gender kata. */
export default function GermanWord({
    german,
    article,
    className,
}: {
    german: string;
    article: string | null;
    className?: string;
}) {
    return (
        <span lang="de" className={cn('font-display font-bold', className)}>
            {article && (
                <span className={cn('mr-[0.3em]', colors[article])}>
                    {article}
                </span>
            )}
            {german}
        </span>
    );
}
