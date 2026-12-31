import { Head, Link } from '@inertiajs/react';
import SessionList from '@/components/conversation/session-list';
import Pager from '@/components/pager';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { index } from '@/routes/learn/conversation';
import type { ConversationSummary, Paginated } from '@/types';

export default function ConversationHistory({
    sessions,
    retentionMonths,
}: {
    sessions: Paginated<ConversationSummary>;
    retentionMonths: number;
}) {
    const t = useT();

    return (
        <div className="grid gap-6">
            <Head title={t('Your conversations')} />
            <div className="flex flex-wrap items-center justify-between gap-4">
                <h1 className="text-2xl font-semibold tracking-tight">
                    {t('Your conversations')}
                </h1>
                <Button asChild>
                    <Link href={index()}>{t('Talk again')}</Link>
                </Button>
            </div>
            {sessions.data.length === 0 ? (
                <p className="text-muted-foreground">
                    {t('You have not talked with a tutor yet.')}
                </p>
            ) : (
                <SessionList sessions={sessions.data} />
            )}
            <Pager page={sessions} />
            <p className="text-sm text-muted-foreground">
                {t(
                    'Texts and feedback are deleted after :count months. You can delete a conversation yourself at any time.',
                    { count: retentionMonths },
                )}
            </p>
        </div>
    );
}
