import { Check } from 'lucide-react';
import { cn } from '@/lib/utils';

/** Tujuan belajar sebagai daftar centang. */
export default function GoalList({
    goals,
    className,
}: {
    goals: string[];
    className?: string;
}) {
    return (
        <ul className={cn('grid max-w-prose gap-2.5', className)}>
            {goals.map((goal) => (
                <li key={goal} className="flex gap-3">
                    <span className="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full bg-tone text-ink">
                        <Check className="size-4" strokeWidth={3} aria-hidden />
                    </span>
                    {goal}
                </li>
            ))}
        </ul>
    );
}
