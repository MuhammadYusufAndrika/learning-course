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
                            'mb-1 text-sm text-muted-foreground',
                            line.speaker === 'user' && 'text-right',
                        )}
                    >
                        {line.speaker === 'user' ? t('You') : tutorName}
                    </p>
                    <p
                        lang="de"
                        className={cn(
                            'rounded-2xl px-4 py-2.5 break-words',
                            line.speaker === 'user'
                                ? 'rounded-tr-sm bg-primary text-primary-foreground'
                                : 'rounded-tl-sm bg-muted',
                        )}
                    >
                        {line.content}
                    </p>
                </li>
            ))}
        </ol>
    );
}
