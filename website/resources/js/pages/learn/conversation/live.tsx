import { Head, Link, router } from '@inertiajs/react';
import { Mic, MicOff, PhoneOff } from 'lucide-react';
import { useEffect, useRef } from 'react';
import TranscriptView from '@/components/conversation/transcript-view';
import TutorAvatar from '@/components/conversation/tutor-avatar';
import VoiceMeter from '@/components/conversation/voice-meter';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useCountdown } from '@/hooks/use-countdown';
import { useVoiceCall } from '@/hooks/use-voice-call';
import { clock, useDuration, useT } from '@/lib/i18n';
import { conversationModes } from '@/lib/labels';
import { request } from '@/lib/request';
import type { CallProblem } from '@/lib/voice/call';
import { complete, index, show } from '@/routes/learn/conversation';
import type { AiQuota, Conversation, Scenario } from '@/types';

export default function ConversationLive({
    session,
    quota,
}: {
    session: Conversation;
    quota: AiQuota;
}) {
    const t = useT();
    const title =
        session.scenario?.title ?? t(conversationModes[session.mode].label);

    return (
        <div className="grid gap-8">
            <Head title={title} />
            <header>
                <h1 className="text-2xl font-semibold tracking-tight">
                    {title}
                </h1>
                <p className="mt-1 text-muted-foreground">
                    {[
                        session.tutor?.name,
                        session.level,
                        t(conversationModes[session.mode].label),
                    ]
                        .filter(Boolean)
                        .join(' · ')}
                </p>
            </header>
            {session.status === 'created' ? (
                <Call session={session} quota={quota} />
            ) : (
                <Interrupted session={session} />
            )}
        </div>
    );
}

/** Halaman dimuat ulang, atau percakapannya berjalan di tab lain. Suaranya tidak bisa disambungkan lagi. */
function Interrupted({ session }: { session: Conversation }) {
    const t = useT();

    const finish = () =>
        request(complete(session.id), {}).finally(() =>
            router.visit(show(session.id), { replace: true }),
        );

    return (
        <section className="grid justify-items-start gap-4 rounded-2xl bg-accent p-6 text-accent-foreground">
            <p className="max-w-prose">
                {t(
                    'This conversation is open in another tab, or it was interrupted. You cannot rejoin it here.',
                )}
            </p>
            <Button onClick={finish}>{t('End it and see the feedback')}</Button>
        </section>
    );
}

function Call({ session, quota }: { session: Conversation; quota: AiQuota }) {
    const t = useT();
    const duration = useDuration();
    const { state, lines, muted, start, end, toggleMute, level } =
        useVoiceCall(session);
    const tutorName = session.tutor?.name ?? t('Tutor');
    const isLive = state.phase === 'live';
    const hasStarted = lines.length > 0;

    useEffect(() => {
        if (state.phase === 'finished') {
            router.visit(show(session.id), { replace: true });
        }
    }, [state.phase, session.id]);

    return (
        <div className="grid gap-8 lg:grid-cols-[1fr_18rem] lg:items-start">
            <div className="grid gap-6">
                <section className="grid justify-items-center gap-5 rounded-2xl bg-accent px-6 py-8 text-center text-accent-foreground">
                    <VoiceMeter
                        level={() => level('tutor')}
                        className="rounded-full shadow-[0_0_0_calc(var(--level)*1.25rem)_color-mix(in_oklab,var(--primary)_25%,transparent)]"
                    >
                        <TutorAvatar
                            tutor={session.tutor}
                            className="size-28 text-4xl"
                        />
                    </VoiceMeter>
                    <div aria-live="polite">
                        {state.phase === 'idle' && (
                            <>
                                <p className="text-lg font-medium">
                                    {t(':name is ready to talk', {
                                        name: tutorName,
                                    })}
                                </p>
                                <p className="mt-1 max-w-prose text-sm">
                                    {t(
                                        'Use headphones if you can, and allow the microphone. You can interrupt the tutor at any time.',
                                    )}
                                </p>
                            </>
                        )}
                        {state.phase === 'connecting' && (
                            <p className="flex items-center gap-2 text-lg">
                                <Spinner /> {t('Connecting…')}
                            </p>
                        )}
                        {(state.phase === 'ending' ||
                            state.phase === 'finished') && (
                            <p className="flex items-center gap-2 text-lg">
                                <Spinner /> {t('Ending the conversation…')}
                            </p>
                        )}
                        {isLive && !hasStarted && (
                            <p className="text-lg">
                                {t('Connected. The tutor speaks first.')}
                            </p>
                        )}
                        {state.phase === 'failed' && (
                            <Problem problem={state.problem} />
                        )}
                    </div>

                    {isLive && <TimeLeft seconds={state.seconds} onEnd={end} />}

                    {state.phase === 'idle' && (
                        <>
                            {state.problem && (
                                <Problem problem={state.problem} />
                            )}
                            <Button size="lg" onClick={start}>
                                <Mic /> {t('Start talking')}
                            </Button>
                            <p className="text-sm">
                                {t('You can talk for up to :duration.', {
                                    duration: duration(
                                        Math.min(
                                            quota.available_seconds,
                                            quota.max_session_seconds,
                                        ),
                                    ),
                                })}
                            </p>
                        </>
                    )}
                    {isLive && (
                        <div className="flex flex-wrap items-center justify-center gap-x-4 gap-y-5">
                            <VoiceMeter
                                level={() => (muted ? 0 : level('user'))}
                                className="rounded-md shadow-[0_0_0_calc(var(--level)*0.6rem)_color-mix(in_oklab,var(--primary)_25%,transparent)]"
                            >
                                <Button
                                    size="lg"
                                    variant="outline"
                                    aria-pressed={muted}
                                    onClick={toggleMute}
                                >
                                    {muted ? <MicOff /> : <Mic />}
                                    {muted
                                        ? t('Microphone is off')
                                        : t('Microphone is on')}
                                </Button>
                            </VoiceMeter>
                            <Button
                                size="lg"
                                variant="destructive"
                                onClick={end}
                            >
                                <PhoneOff /> {t('End conversation')}
                            </Button>
                        </div>
                    )}
                    {state.phase === 'failed' && (
                        <Button asChild>
                            <Link href={index()}>{t('Start again')}</Link>
                        </Button>
                    )}
                </section>

                {hasStarted && (
                    <LiveTranscript lines={lines} tutorName={tutorName} />
                )}
            </div>
            {session.briefing && <Briefing scenario={session.briefing} />}
        </div>
    );
}

function LiveTranscript({
    lines,
    tutorName,
}: React.ComponentProps<typeof TranscriptView>) {
    const t = useT();
    const box = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const element = box.current;

        // Siswa yang menggulir ke atas untuk membaca tidak ditarik ke bawah lagi.
        if (
            element &&
            element.scrollHeight - element.scrollTop - element.clientHeight <
                160
        ) {
            element.scrollTop = element.scrollHeight;
        }
    }, [lines]);

    return (
        <section aria-label={t('Conversation')}>
            <div
                ref={box}
                tabIndex={0}
                className="max-h-96 overflow-y-auto rounded-lg border p-4 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <TranscriptView lines={lines} tutorName={tutorName} />
            </div>
        </section>
    );
}

function TimeLeft({ seconds, onEnd }: { seconds: number; onEnd: () => void }) {
    const t = useT();
    const left = useCountdown(seconds, onEnd);

    return (
        <div>
            <p className="text-3xl font-semibold tabular-nums" role="timer">
                {clock(left)}
            </p>
            <p className="text-sm" aria-live="polite">
                {left <= 60
                    ? t('Less than a minute left. Time to say goodbye.')
                    : t('left in this conversation')}
            </p>
        </div>
    );
}

function Briefing({ scenario }: { scenario: Scenario }) {
    const t = useT();

    return (
        <aside className="grid gap-4 rounded-lg border p-5">
            <p>{scenario.description}</p>
            {scenario.user_role && (
                <div>
                    <h2 className="text-sm text-muted-foreground">
                        {t('Your role')}
                    </h2>
                    <p>{scenario.user_role}</p>
                </div>
            )}
            {scenario.goals.length > 0 && (
                <div>
                    <h2 className="text-sm text-muted-foreground">
                        {t('Try to do this')}
                    </h2>
                    <ul className="mt-1 list-disc space-y-1 pl-5">
                        {scenario.goals.map((goal) => (
                            <li key={goal}>{goal}</li>
                        ))}
                    </ul>
                </div>
            )}
        </aside>
    );
}

function Problem({ problem }: { problem: CallProblem }) {
    const t = useT();
    const messages = {
        no_permission: t(
            'The microphone is blocked. Allow it in the address bar of your browser, then try again.',
        ),
        no_microphone: t(
            'No microphone was found. Connect one, then try again.',
        ),
        not_supported: t(
            'The microphone could not be used. It may be in use by another app, or your browser does not support it.',
        ),
        connection_failed: t(
            'The connection failed. If the tutor never spoke, your AI minutes were not used.',
        ),
    };

    return (
        <p role="alert" className="max-w-prose font-medium">
            {typeof problem === 'string'
                ? messages[problem]
                : problem.message || messages.connection_failed}
        </p>
    );
}
