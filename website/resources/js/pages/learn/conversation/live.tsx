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
import { tutorTone } from '@/lib/tones';
import { cn } from '@/lib/utils';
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
        <div className="grid gap-6 pt-8">
            <Head title={title} />
            <header>
                <h1 className="text-3xl font-extrabold tracking-tight">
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
        <section className="grid justify-items-start gap-4 rounded-[2rem] bg-tone-soft p-6 text-lg">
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
                <section
                    className={cn(
                        tutorTone(session.tutor?.name ?? ''),
                        'grid justify-items-center gap-6 rounded-[2rem] bg-tone-soft px-6 py-10 text-center',
                    )}
                >
                    <VoiceMeter
                        level={() => level('tutor')}
                        className="rounded-full shadow-[0_0_0_0.75rem_var(--background),0_0_0_calc(0.75rem+var(--level)*2rem)_var(--tone)]"
                    >
                        <TutorAvatar
                            tutor={session.tutor}
                            className="size-40"
                        />
                    </VoiceMeter>
                    <div aria-live="polite">
                        {state.phase === 'idle' && (
                            <>
                                <p className="font-display text-2xl font-bold">
                                    {t(':name is ready to talk', {
                                        name: tutorName,
                                    })}
                                </p>
                                <p className="mt-1.5 max-w-prose">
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
                                className="rounded-2xl shadow-[0_0_0_calc(var(--level)*0.75rem)_var(--tone)]"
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
                className="max-h-96 overflow-y-auto rounded-[2rem] border-2 p-5 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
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
            <p
                className="font-display text-5xl font-extrabold tabular-nums"
                role="timer"
            >
                {clock(left)}
            </p>
            <p aria-live="polite">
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
        <aside className="grid gap-5 rounded-[2rem] bg-tone p-6 text-ink tone-sun">
            <p>{scenario.description}</p>
            {scenario.user_role && (
                <div>
                    <h2 className="font-bold">{t('Your role')}</h2>
                    <p>{scenario.user_role}</p>
                </div>
            )}
            {scenario.goals.length > 0 && (
                <div>
                    <h2 className="font-bold">{t('Try to do this')}</h2>
                    <Goals goals={scenario.goals} />
                </div>
            )}
        </aside>
    );
}

/** Siswa mencentang sendiri tujuan yang sudah dicapai. Tidak disimpan dan tidak dinilai. */
function Goals({ goals }: { goals: string[] }) {
    return (
        <ul className="mt-2 grid gap-2">
            {goals.map((goal) => (
                <li key={goal}>
                    <label className="flex cursor-pointer gap-2.5 has-checked:line-through has-checked:opacity-60">
                        <input
                            type="checkbox"
                            className="mt-1 size-5 shrink-0 accent-ink"
                        />
                        {goal}
                    </label>
                </li>
            ))}
        </ul>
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
