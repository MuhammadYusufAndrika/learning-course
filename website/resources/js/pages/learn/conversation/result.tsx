import { Head, Link, router, usePoll } from '@inertiajs/react';
import { useEffect } from 'react';
import EvaluationView from '@/components/conversation/evaluation-view';
import QuotaNote from '@/components/conversation/quota-note';
import TranscriptView from '@/components/conversation/transcript-view';
import TutorAvatar from '@/components/conversation/tutor-avatar';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { clock, useFormatDate, useT } from '@/lib/i18n';
import { conversationModes } from '@/lib/labels';
import { pricing } from '@/routes';
import { destroy, history, index } from '@/routes/learn/conversation';
import { retry } from '@/routes/learn/conversation/evaluation';
import type { AiQuota, Conversation } from '@/types';

export default function ConversationResult({
    session,
    quota,
}: {
    session: Conversation;
    quota: AiQuota;
}) {
    const t = useT();
    const formatDate = useFormatDate();
    const title =
        session.scenario?.title ?? t(conversationModes[session.mode].label);
    const reasons: Record<string, string> = {
        time_limit: t('The time was up.'),
        connection_lost: t('The connection was lost.'),
        connection_failed: t('The connection was lost.'),
    };
    const reason = reasons[session.end_reason ?? ''];

    return (
        <div className="grid gap-10">
            <Head title={title} />
            <header className="flex flex-wrap items-center justify-between gap-6 rounded-2xl bg-accent p-6 text-accent-foreground">
                <div className="flex items-center gap-4">
                    <TutorAvatar tutor={session.tutor} className="size-14" />
                    <div>
                        <h1 className="text-xl font-semibold">{title}</h1>
                        <p className="text-sm">
                            {[
                                session.tutor?.name,
                                session.level,
                                formatDate(session.created_at),
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                        <p className="mt-1 text-sm">
                            {t('You talked for :time.', {
                                time: clock(session.billed_seconds ?? 0),
                            })}{' '}
                            {reason}
                        </p>
                    </div>
                </div>
                <div className="grid justify-items-start gap-2 text-sm">
                    <QuotaNote quota={quota} />
                    <Button asChild>
                        <Link href={index()}>{t('Talk again')}</Link>
                    </Button>
                </div>
            </header>

            {session.is_locked ? (
                <section className="grid justify-items-start gap-4 rounded-lg border p-6">
                    <p className="max-w-prose">
                        {t(
                            'Your plan only opens your latest conversations. This one is kept and opens again with a paid plan.',
                        )}
                    </p>
                    <Button asChild>
                        <Link href={pricing()}>{t('See plans')}</Link>
                    </Button>
                </section>
            ) : (
                <Content session={session} />
            )}

            <footer className="flex flex-wrap items-center justify-between gap-4 border-t pt-6">
                <Link
                    href={history()}
                    className="font-medium underline underline-offset-4"
                >
                    {t('All conversations')}
                </Link>
                <DeleteButton id={session.id} />
            </footer>
        </div>
    );
}

function Content({ session }: { session: Conversation }) {
    const t = useT();

    return (
        <>
            <Feedback session={session} />

            <section>
                <h2 className="mb-4 text-lg font-semibold">
                    {t('Conversation')}
                </h2>
                {session.messages.length > 0 ? (
                    <TranscriptView
                        lines={session.messages}
                        tutorName={session.tutor?.name ?? t('Tutor')}
                    />
                ) : (
                    <p className="text-muted-foreground">
                        {session.transcript_deleted
                            ? t(
                                  'The text of this conversation was deleted, as you chose or after 12 months.',
                              )
                            : t('Nothing was said in this conversation.')}
                    </p>
                )}
            </section>
        </>
    );
}

function Feedback({ session }: { session: Conversation }) {
    const t = useT();
    const { evaluation } = session;

    if (evaluation === null) {
        return null;
    }

    switch (evaluation.status) {
        case 'completed':
            return <EvaluationView evaluation={evaluation} />;
        case 'pending':
            return <Pending />;
        case 'not_enough_speech':
            return (
                <p className="max-w-prose">
                    {t(
                        'You spoke less than 30 seconds, so there is no score this time. Try to answer in longer sentences next time.',
                    )}
                </p>
            );
        case 'failed':
            return (
                <div className="grid justify-items-start gap-3">
                    <p>{t('The feedback could not be made this time.')}</p>
                    {!session.transcript_deleted && (
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.post(
                                    retry(session.id),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            {t('Try again')}
                        </Button>
                    )}
                </div>
            );
    }
}

function Pending() {
    const t = useT();
    const { start, stop } = usePoll(
        3000,
        { only: ['session'] },
        { autoStart: false },
    );

    useEffect(() => {
        start();

        return stop;
    }, [start, stop]);

    return (
        <p role="status" className="flex items-center gap-3">
            <Spinner />
            {t('Your feedback is being written. This takes about a minute.')}
        </p>
    );
}

function DeleteButton({ id }: { id: string }) {
    const t = useT();

    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button variant="outline">{t('Delete conversation')}</Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>{t('Delete this conversation?')}</DialogTitle>
                <DialogDescription>
                    {t(
                        'The text and the feedback will be gone for good. The minutes you used are not returned.',
                    )}
                </DialogDescription>
                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button variant="secondary">{t('Cancel')}</Button>
                    </DialogClose>
                    <Button
                        variant="destructive"
                        onClick={() => router.delete(destroy(id))}
                    >
                        {t('Delete')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
