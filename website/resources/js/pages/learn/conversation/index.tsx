import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import ConsentForm from '@/components/conversation/consent-form';
import QuotaNote from '@/components/conversation/quota-note';
import SessionList from '@/components/conversation/session-list';
import TutorAvatar from '@/components/conversation/tutor-avatar';
import PageBand from '@/components/page-band';
import { Button } from '@/components/ui/button';
import { useDuration, useT } from '@/lib/i18n';
import { conversationModes } from '@/lib/labels';
import { levelTone, optionClass, tutorTone } from '@/lib/tones';
import { cn } from '@/lib/utils';
import { settings as aiSettings } from '@/routes/admin/ai';
import { history, show, store } from '@/routes/learn/conversation';
import type {
    AiQuota,
    ConversationMode,
    ConversationSummary,
    Scenario,
    Tutor,
    VoiceConsent,
} from '@/types';

type Props = {
    tutors: Tutor[];
    scenarios: Scenario[];
    levels: string[];
    currentLevel: string | null;
    quota: AiQuota;
    consent: VoiceConsent;
    recent: ConversationSummary[];
};

export default function ConversationIndex({
    tutors,
    scenarios,
    levels,
    currentLevel,
    quota,
    consent,
    recent,
}: Props) {
    const t = useT();
    const running = quota.running_session_id;
    const duration = useDuration();
    const canManageAi = usePage().props.auth.permissions.includes('ai.manage');
    const [isEditingConsent, setIsEditingConsent] = useState(false);

    const closed =
        quota.availability === 'open'
            ? null
            : quota.availability === 'paused'
              ? t(
                    'AI conversations are paused for now. Please try again later.',
                )
              : t('AI conversations are not set up yet.');

    // Alasan tombol tidak bisa ditekan, ditulis tepat di sampingnya.
    const blocker =
        closed ??
        (running !== null
            ? t('Finish your open conversation first.')
            : quota.needs_verification
              ? t('Confirm your email address to get your free AI minutes.')
              : quota.available_seconds < quota.min_session_seconds
                ? t('Your AI minutes are not enough to start a conversation.')
                : null);

    return (
        <div className="grid gap-10">
            <Head title={t('AI Tutor')} />
            <PageBand
                title={t('Speak German with an AI tutor')}
                description={t(
                    'Talk out loud, make mistakes, and get feedback at the end.',
                )}
                mood="happy"
                actions={
                    <div>
                        <QuotaNote quota={quota} />
                        <p>
                            {t('One conversation lasts up to :duration.', {
                                duration: duration(quota.max_session_seconds),
                            })}
                        </p>
                    </div>
                }
            />

            {running !== null && (
                <Notice>
                    <p>{t('A conversation is still open.')}</p>
                    <Button variant="outline" size="sm" asChild>
                        <Link href={show(running)}>{t('Go there')}</Link>
                    </Button>
                </Notice>
            )}
            {closed !== null && (
                <Notice>
                    <p>{closed}</p>
                    {canManageAi && (
                        <Button variant="outline" size="sm" asChild>
                            <Link href={aiSettings()}>
                                {t('Open AI settings')}
                            </Link>
                        </Button>
                    )}
                </Notice>
            )}

            {!consent.voice || isEditingConsent ? (
                <ConsentForm
                    consent={consent}
                    onSaved={() => setIsEditingConsent(false)}
                />
            ) : tutors.length === 0 ? (
                <p className="text-muted-foreground">
                    {t('No tutors are available yet.')}
                </p>
            ) : (
                <Choices
                    tutors={tutors}
                    scenarios={scenarios}
                    levels={levels}
                    currentLevel={currentLevel}
                    blocker={blocker}
                />
            )}

            {recent.length > 0 && (
                <section>
                    <div className="mb-3 flex items-baseline justify-between gap-4">
                        <h2 className="text-2xl font-extrabold tracking-tight">
                            {t('Your last conversations')}
                        </h2>
                        <Link
                            href={history()}
                            className="font-semibold text-primary underline-offset-4 hover:underline"
                        >
                            {t('See all')}
                        </Link>
                    </div>
                    <SessionList sessions={recent} />
                </section>
            )}

            {consent.voice && !isEditingConsent && (
                <p className="text-sm text-muted-foreground">
                    {consent.transcript
                        ? t('The text of your conversations is kept.')
                        : t(
                              'The text of your conversations is deleted after the feedback.',
                          )}{' '}
                    <button
                        type="button"
                        onClick={() => setIsEditingConsent(true)}
                        className="font-medium underline underline-offset-4"
                    >
                        {t('Change')}
                    </button>
                </p>
            )}
        </div>
    );
}

function Notice({ children }: { children: React.ReactNode }) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-tone-soft px-5 py-4 text-lg">
            {children}
        </div>
    );
}

function Choices({
    tutors,
    scenarios,
    levels,
    currentLevel,
    blocker,
}: Pick<Props, 'tutors' | 'scenarios' | 'levels' | 'currentLevel'> & {
    blocker: string | null;
}) {
    const t = useT();
    const [level, setLevel] = useState(currentLevel ?? levels[0]);
    const [tutorId, setTutorId] = useState(
        (
            tutors.find((tutor) => tutor.recommended_levels.includes(level)) ??
            tutors[0]
        ).id,
    );
    const [mode, setMode] = useState<ConversationMode>('guided');
    const [scenarioId, setScenarioId] = useState<string | null>(null);
    const [processing, setProcessing] = useState(false);
    const fitting = scenarios.filter(
        (scenario) => scenario.mode === mode && scenario.levels.includes(level),
    );
    const scenario = fitting.find(({ id }) => id === scenarioId);
    const reason =
        blocker ??
        (mode === 'free' || scenario !== undefined
            ? null
            : mode === 'guided'
              ? t('Choose a topic first.')
              : t('Choose a scene first.'));

    const start = () =>
        router.post(
            store(),
            {
                tutor_id: tutorId,
                level,
                mode,
                scenario_id: scenario?.id ?? null,
            },
            {
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );

    return (
        <form
            className="grid gap-10"
            onSubmit={(event) => {
                event.preventDefault();
                start();
            }}
        >
            <fieldset>
                <legend className="mb-4 text-2xl font-extrabold tracking-tight">
                    {t('Your level')}
                </legend>
                <div className="grid grid-cols-3 gap-3 sm:flex">
                    {levels.map((code) => (
                        <label
                            key={code}
                            className={cn(
                                levelTone(code),
                                optionClass,
                                'py-2.5 text-center font-display text-lg font-bold sm:px-6',
                            )}
                        >
                            <input
                                type="radio"
                                name="level"
                                className="sr-only"
                                checked={level === code}
                                onChange={() => setLevel(code)}
                            />
                            {code}
                        </label>
                    ))}
                </div>
            </fieldset>

            <fieldset>
                <legend className="mb-4 text-2xl font-extrabold tracking-tight">
                    {t('Your tutor')}
                </legend>
                <div className="grid gap-x-3 gap-y-4 sm:grid-cols-3">
                    {tutors.map((tutor) => (
                        <label
                            key={tutor.id}
                            className={cn(
                                tutorTone(tutor.name),
                                optionClass,
                                'group flex items-center gap-4 p-4',
                            )}
                        >
                            <input
                                type="radio"
                                name="tutor"
                                className="sr-only"
                                checked={tutorId === tutor.id}
                                onChange={() => setTutorId(tutor.id)}
                            />
                            <TutorAvatar
                                tutor={tutor}
                                className="size-16 rounded-full ring-ink group-has-checked:ring-3"
                            />
                            <span>
                                <span className="block font-display text-xl font-bold">
                                    {tutor.name}
                                </span>
                                <span className="block">
                                    {tutor.description}
                                </span>
                            </span>
                        </label>
                    ))}
                </div>
            </fieldset>

            <fieldset>
                <legend className="mb-4 text-2xl font-extrabold tracking-tight">
                    {t('What do you want to practise?')}
                </legend>
                <div className="grid gap-x-3 gap-y-4 sm:grid-cols-3">
                    {Object.entries(conversationModes).map(([key, item]) => (
                        <label
                            key={key}
                            className={cn(optionClass, 'px-5 py-4')}
                        >
                            <input
                                type="radio"
                                name="mode"
                                className="sr-only"
                                checked={mode === key}
                                onChange={() =>
                                    setMode(key as ConversationMode)
                                }
                            />
                            <span className="block font-display text-lg font-bold">
                                {t(item.label)}
                            </span>
                            <span className="block">{t(item.description)}</span>
                        </label>
                    ))}
                </div>
            </fieldset>

            {mode !== 'free' && (
                <fieldset>
                    <legend className="mb-4 text-2xl font-extrabold tracking-tight">
                        {mode === 'guided' ? t('Topic') : t('Scene')}
                    </legend>
                    {fitting.length === 0 ? (
                        <p className="text-muted-foreground">
                            {t(
                                'Nothing here for this level yet. Try another level or free talk.',
                            )}
                        </p>
                    ) : (
                        <div className="grid gap-x-3 gap-y-4 sm:grid-cols-2">
                            {fitting.map((item) => (
                                <label
                                    key={item.id}
                                    className={cn(optionClass, 'px-5 py-4')}
                                >
                                    <input
                                        type="radio"
                                        name="scenario"
                                        className="sr-only"
                                        checked={scenario?.id === item.id}
                                        onChange={() => setScenarioId(item.id)}
                                    />
                                    <span className="block font-display text-lg font-bold">
                                        {item.title}
                                    </span>
                                    <span className="block">
                                        {item.description}
                                    </span>
                                </label>
                            ))}
                        </div>
                    )}
                </fieldset>
            )}

            <div className="flex flex-wrap items-center gap-x-6 gap-y-3">
                <Button
                    type="submit"
                    size="lg"
                    disabled={reason !== null || processing}
                    aria-describedby="start-note"
                >
                    {t('Continue')}
                </Button>
                <p
                    id="start-note"
                    className={cn(
                        'max-w-sm',
                        reason === null
                            ? 'text-muted-foreground'
                            : 'font-semibold',
                    )}
                >
                    {reason ??
                        t(
                            'Time counts per second while you are connected. A failed connection is not counted.',
                        )}
                </p>
            </div>
        </form>
    );
}
