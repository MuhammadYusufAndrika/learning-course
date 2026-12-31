import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { ConversationLine } from '@/types';

export default function TranscriptView({
    lines,
    tutorName,
}: {
    lines: ConversationLine[];
    tutorName: string;
}) {
    const t = useT();

    return (
        <ol className="grid gap-4">
            {lines.map((line) => (
                <li
                    key={line.sequence}
                    className={cn(
                        'max-w-[85%] sm:max-w-[70%]',
                        line.speaker === 'user'
                            ? 'justify-self-end'
                            : 'justify-self-start',
                    )}
                >
                    <p
                        className={cn(
                            'mb-1 px-1 font-display text-sm font-bold text-tone-strong',
                            line.speaker === 'user' && 'text-right',
                        )}
                    >
                        {line.speaker === 'user' ? t('You') : tutorName}
                    </p>
                    <p
                        lang="de"
                        className={cn(
                            'rounded-3xl px-4 py-3 text-lg leading-snug break-words',
                            line.speaker === 'user'
                                ? 'rounded-tr-md bg-primary text-primary-foreground'
                                : 'rounded-tl-md bg-tone-soft',
                        )}
                    >
                        {line.content}
                    </p>
                </li>
            ))}
        </ol>
    );
}
