import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { useT } from '@/lib/i18n';
import { request } from '@/lib/request';
import { consent as consentRoute } from '@/routes/learn/conversation';
import type { VoiceConsent } from '@/types';

/** Dua persetujuan terpisah. Hanya pemrosesan suara yang wajib untuk berbicara dengan tutor. */
export default function ConsentForm({
    consent,
    onSaved,
}: {
    consent: VoiceConsent;
    onSaved: () => void;
}) {
    const t = useT();
    const [choice, setChoice] = useState(consent);
    const [state, setState] = useState<'ready' | 'saving' | 'failed'>('ready');
    const choices = [
        {
            name: 'voice' as const,
            title: t('Process my voice'),
            detail: t(
                'Your voice is sent to an AI service while you talk. We do not save recordings. Needed to talk with a tutor.',
            ),
        },
        {
            name: 'transcript' as const,
            title: t('Keep the text of my conversations'),
            detail: t(
                'So you can read them again for up to 12 months. Without this, the text is deleted after your feedback is ready.',
            ),
        },
    ];

    const save = () => {
        setState('saving');
        request(consentRoute(), choice).then(
            () => router.reload({ only: ['consent'], onSuccess: onSaved }),
            () => setState('failed'),
        );
    };

    return (
        <section
            aria-labelledby="consent-title"
            className="grid gap-6 rounded-[2rem] bg-tone-soft p-6 sm:p-8"
        >
            <div>
                <h2 id="consent-title" className="text-2xl font-extrabold">
                    {t('Your voice and your privacy')}
                </h2>
                <p className="mt-1 max-w-prose">
                    {t(
                        'The tutor is an AI, not a person. It can make mistakes. Do not share secrets while you talk.',
                    )}
                </p>
            </div>
            {choices.map(({ name, title, detail }) => (
                <div key={name} className="flex max-w-prose gap-3">
                    <Checkbox
                        id={`consent-${name}`}
                        aria-describedby={`consent-${name}-detail`}
                        checked={choice[name]}
                        onCheckedChange={(checked) =>
                            setChoice({ ...choice, [name]: checked === true })
                        }
                        className="mt-1 border-foreground/50 bg-background"
                    />
                    <div>
                        <label
                            htmlFor={`consent-${name}`}
                            className="text-lg font-semibold"
                        >
                            {title}
                        </label>
                        <p
                            id={`consent-${name}-detail`}
                            className="text-muted-foreground"
                        >
                            {detail}
                        </p>
                    </div>
                </div>
            ))}
            <div className="flex flex-wrap items-center gap-3">
                <Button
                    size="lg"
                    onClick={save}
                    disabled={
                        state === 'saving' || (!choice.voice && !consent.voice)
                    }
                >
                    {t('Save my choice')}
                </Button>
                {state === 'failed' && (
                    <p role="alert">{t('Not saved. Please try again.')}</p>
                )}
            </div>
        </section>
    );
}
