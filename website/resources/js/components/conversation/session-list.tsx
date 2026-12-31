import { Link } from '@inertiajs/react';
import { ChevronRight, Lock } from 'lucide-react';
import TutorAvatar from '@/components/conversation/tutor-avatar';
import { clock, useFormatDate, useT } from '@/lib/i18n';
import { conversationModes } from '@/lib/labels';
import { show } from '@/routes/learn/conversation';
import type { ConversationSummary } from '@/types';

export default function SessionList({
    sessions,
}: {
    sessions: ConversationSummary[];
}) {
    const t = useT();
    const formatDate = useFormatDate();

    return (
        <ul className="divide-y overflow-hidden rounded-lg border">
            {sessions.map((session) => (
                <li key={session.id}>
                    <Link
                        href={show(session.id)}
                        className="flex items-center gap-3 px-4 py-3 hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset"
                    >
                        <TutorAvatar
                            tutor={session.tutor}
                            className="size-10 text-sm"
                        />
                        <div className="min-w-0 flex-1">
                            <p className="truncate font-medium">
                                {session.scenario?.title ??
                                    t(conversationModes[session.mode].label)}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {[
                                    session.tutor?.name,
                                    session.level,
                                    clock(session.billed_seconds ?? 0),
                                    formatDate(session.created_at),
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </p>
                        </div>
                        {session.is_locked ? (
                            <Lock
                                className="size-4"
                                aria-label={t('Paid plan')}
                            />
                        ) : (
                            <ChevronRight
                                className="size-4 text-muted-foreground"
                                aria-hidden
                            />
                        )}
                    </Link>
                </li>
            ))}
        </ul>
    );
}
