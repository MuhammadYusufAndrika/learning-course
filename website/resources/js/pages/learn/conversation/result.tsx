import { Head, Link, router, usePoll } from '@inertiajs/react';
import { useEffect } from 'react';
import EvaluationView from '@/components/conversation/evaluation-view';
import QuotaNote from '@/components/conversation/quota-note';
import TranscriptView from '@/components/conversation/transcript-view';
import TutorAvatar from '@/components/conversation/tutor-avatar';
import Mascot from '@/components/mascot';
import PageBand from '@/components/page-band';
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
            <PageBand
                back={{ href: index(), label: t('AI Tutor') }}
                title={
                    <span className="flex items-center gap-4">
                        <TutorAvatar
                            tutor={session.tutor}
                            className="size-16 rounded-full ring-4 ring-white"
                        />
                        {title}
                    </span>
                }
                description={
                    <>
                        <p>
                            {[
                                session.tutor?.name,
                                session.level,
                                formatDate(session.created_at),
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                        <p className="font-semibold">
                            {t('You talked for :time.', {
                                time: clock(session.billed_seconds ?? 0),
                            })}{' '}
                            {reason}
                        </p>
                    </>
                }
                actions={
                    <>
                        <Button size="lg" variant="ink" asChild>
                            <Link href={index()}>{t('Talk again')}</Link>
                        </Button>
                        <QuotaNote quota={quota} />
                    </>
                }
            />

            {session.is_locked ? (
                <section className="grid justify-items-start gap-4 rounded-[2rem] bg-tone-soft p-6 text-lg">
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

            <footer className="flex flex-wrap items-center justify-between gap-4 border-t-2 pt-6">
                <Link
                    href={history()}
                    className="font-semibold text-primary underline-offset-4 hover:underline"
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
                <h2 className="mb-5 text-2xl font-extrabold tracking-tight">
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
                <p className="max-w-prose text-lg">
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
        <p
            role="status"
            className="flex items-center gap-4 text-lg font-medium"
        >
            <Mascot mood="think" className="size-20 animate-pulse" />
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
