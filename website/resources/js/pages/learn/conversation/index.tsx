import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import ConsentForm from '@/components/conversation/consent-form';
import QuotaNote from '@/components/conversation/quota-note';
import SessionList from '@/components/conversation/session-list';
import TutorAvatar from '@/components/conversation/tutor-avatar';
import { Button } from '@/components/ui/button';
import { useDuration, useT } from '@/lib/i18n';
import { conversationModes } from '@/lib/labels';
import { cn } from '@/lib/utils';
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

const optionClass =
    'cursor-pointer rounded-lg border has-checked:border-primary has-checked:bg-accent has-checked:text-accent-foreground has-focus-visible:ring-2 has-focus-visible:ring-ring hover:border-primary';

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
    const [isEditingConsent, setIsEditingConsent] = useState(false);

    return (
        <div className="grid gap-10">
            <Head title={t('AI Tutor')} />
            <header className="flex flex-wrap items-start justify-between gap-x-8 gap-y-3">
                <div className="max-w-prose">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {t('Speak German with an AI tutor')}
                    </h1>
                    <p className="mt-1 text-muted-foreground">
                        {t(
                            'Talk out loud, make mistakes, and get feedback at the end.',
                        )}
                    </p>
                </div>
                <div className="text-sm">
                    <QuotaNote quota={quota} />
                    <p className="text-muted-foreground">
                        {t('One conversation lasts up to :duration.', {
                            duration: duration(quota.max_session_seconds),
                        })}
                    </p>
                </div>
            </header>

            {running !== null && (
                <Notice>
                    <p>{t('A conversation is still open.')}</p>
                    <Button variant="outline" size="sm" asChild>
                        <Link href={show(running)}>{t('Go there')}</Link>
                    </Button>
                </Notice>
            )}
            {quota.availability !== 'open' && (
                <Notice>
                    <p>
                        {quota.availability === 'paused'
                            ? t(
                                  'AI conversations are paused for now. Please try again later.',
                              )
                            : t('AI conversations are not set up yet.')}
                    </p>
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
                    canStart={
                        running === null &&
                        quota.availability === 'open' &&
                        quota.available_seconds >= quota.min_session_seconds
                    }
                    hint={
                        !quota.needs_verification &&
                        quota.available_seconds < quota.min_session_seconds
                            ? t(
                                  'Your AI minutes are not enough to start a conversation.',
                              )
                            : t(
                                  'Time counts per second while you are connected. A failed connection is not counted.',
                              )
                    }
                />
            )}

            {recent.length > 0 && (
                <section>
                    <div className="mb-3 flex items-baseline justify-between gap-4">
                        <h2 className="text-lg font-semibold">
                            {t('Your last conversations')}
                        </h2>
                        <Link
                            href={history()}
                            className="text-sm font-medium underline underline-offset-4"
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
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-accent px-4 py-3 text-accent-foreground">
            {children}
        </div>
    );
}

function Choices({
    tutors,
    scenarios,
    levels,
    currentLevel,
    canStart,
    hint,
}: Pick<Props, 'tutors' | 'scenarios' | 'levels' | 'currentLevel'> & {
    canStart: boolean;
    hint: string;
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
            className="grid gap-8"
            onSubmit={(event) => {
                event.preventDefault();
                start();
            }}
        >
            <fieldset>
                <legend className="mb-3 text-lg font-semibold">
                    {t('Your level')}
                </legend>
                <div className="grid grid-cols-6 gap-2 sm:flex">
                    {levels.map((code) => (
                        <label
                            key={code}
                            className={cn(
                                optionClass,
                                'py-2 text-center font-medium sm:px-4',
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
                <legend className="mb-3 text-lg font-semibold">
                    {t('Your tutor')}
                </legend>
                <div className="grid gap-2 sm:grid-cols-3">
                    {tutors.map((tutor) => (
                        <label
                            key={tutor.id}
                            className={cn(optionClass, 'flex gap-3 p-4')}
                        >
                            <input
                                type="radio"
                                name="tutor"
                                className="sr-only"
                                checked={tutorId === tutor.id}
                                onChange={() => setTutorId(tutor.id)}
                            />
                            <TutorAvatar tutor={tutor} />
                            <span>
                                <span className="block font-semibold">
                                    {tutor.name}
                                </span>
                                <span className="block text-sm">
                                    {tutor.description}
                                </span>
                            </span>
                        </label>
                    ))}
                </div>
            </fieldset>

            <fieldset>
                <legend className="mb-3 text-lg font-semibold">
                    {t('What do you want to practise?')}
                </legend>
                <div className="grid gap-2 sm:grid-cols-3">
                    {Object.entries(conversationModes).map(([key, item]) => (
                        <label
                            key={key}
                            className={cn(optionClass, 'px-4 py-3')}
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
                            <span className="block font-medium">
                                {t(item.label)}
                            </span>
                            <span className="block text-sm">
                                {t(item.description)}
                            </span>
                        </label>
                    ))}
                </div>
            </fieldset>

            {mode !== 'free' && (
                <fieldset>
                    <legend className="mb-3 text-lg font-semibold">
                        {mode === 'guided' ? t('Topic') : t('Scene')}
                    </legend>
                    {fitting.length === 0 ? (
                        <p className="text-muted-foreground">
                            {t(
                                'Nothing here for this level yet. Try another level or free talk.',
                            )}
                        </p>
                    ) : (
                        <div className="grid gap-2 sm:grid-cols-2">
                            {fitting.map((item) => (
                                <label
                                    key={item.id}
                                    className={cn(optionClass, 'px-4 py-3')}
                                >
                                    <input
                                        type="radio"
                                        name="scenario"
                                        className="sr-only"
                                        checked={scenario?.id === item.id}
                                        onChange={() => setScenarioId(item.id)}
                                    />
                                    <span className="block font-medium">
                                        {item.title}
                                    </span>
                                    <span className="block text-sm">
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
                    disabled={
                        !canStart ||
                        processing ||
                        (mode !== 'free' && scenario === undefined)
                    }
                >
                    {t('Continue')}
                </Button>
                <p className="text-sm text-muted-foreground">
                    {canStart && mode === 'guided' && scenario === undefined
                        ? t('Choose a topic first.')
                        : canStart &&
                            mode === 'roleplay' &&
                            scenario === undefined
                          ? t('Choose a scene first.')
                          : hint}
                </p>
            </div>
        </form>
    );
}
