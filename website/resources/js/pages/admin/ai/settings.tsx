import { Form, Head, router, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useDollars, useT } from '@/lib/i18n';
import { settings } from '@/routes/admin/ai';
import {
    activate,
    check,
    update as updateProvider,
} from '@/routes/admin/ai/providers';
import { update } from '@/routes/admin/ai/settings';
import type { AiGeneralSettings, AiProvider } from '@/types';

type Props = {
    providers: AiProvider[];
    general: AiGeneralSettings;
    costToday: number;
};

const priceLabels: Record<string, string> = {
    per_minute: 'USD per minute',
    input: 'USD per 1 million tokens in',
    output: 'USD per 1 million tokens out',
};

export default function AiSettings({ providers, general, costToday }: Props) {
    const t = useT();
    const dollars = useDollars();
    const groups = [
        [
            'voice',
            t('Voice'),
            t(
                'Talks with students. Claude is not listed because it has no voice conversations in its API.',
            ),
        ],
        [
            'text',
            t('Text'),
            t('Writes the feedback after a conversation and checks answers.'),
        ],
    ] as const;

    return (
        <div className="max-w-4xl space-y-12 p-6">
            <Head title={t('AI settings')} />
            <section>
                <Heading title={t('AI settings')} />
                <Form
                    {...update.form()}
                    transform={(data) => ({
                        ...data,
                        sessions_enabled: data.sessions_enabled === 'on',
                    })}
                    options={{ preserveScroll: true }}
                    className="grid gap-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <label className="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    name="sessions_enabled"
                                    defaultChecked={general.sessions_enabled}
                                    className="size-4 accent-primary"
                                />
                                {t('Students can start conversations')}
                            </label>
                            <div className="grid gap-5 sm:grid-cols-2">
                                <div className="grid content-start gap-2">
                                    <Label htmlFor="daily_cost_limit">
                                        {t('Email admins when a day costs')}
                                    </Label>
                                    <Input
                                        id="daily_cost_limit"
                                        name="daily_cost_limit"
                                        type="number"
                                        min={0}
                                        step="0.01"
                                        defaultValue={general.daily_cost_limit}
                                    />
                                    <p className="text-sm text-muted-foreground">
                                        {t(
                                            'In USD. 0 means no email. Conversations are not stopped. Today: :amount.',
                                            { amount: dollars(costToday) },
                                        )}
                                    </p>
                                    <InputError
                                        message={errors.daily_cost_limit}
                                    />
                                </div>
                                <div className="grid content-start gap-2">
                                    <Label htmlFor="free_minutes">
                                        {t('Free minutes for each account')}
                                    </Label>
                                    <Input
                                        id="free_minutes"
                                        name="free_minutes"
                                        type="number"
                                        min={0}
                                        max={600}
                                        defaultValue={general.free_minutes}
                                    />
                                    <p className="text-sm text-muted-foreground">
                                        {t(
                                            'Given once. Accounts that already got theirs do not change.',
                                        )}
                                    </p>
                                    <InputError message={errors.free_minutes} />
                                </div>
                            </div>
                            <div>
                                <Button disabled={processing}>
                                    {t('Save')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </section>

            {groups.map(([kind, title, description]) => (
                <section key={kind}>
                    <Heading
                        variant="small"
                        title={title}
                        description={description}
                    />
                    <ul className="mt-4 divide-y rounded-lg border">
                        {providers
                            .filter((provider) => provider.kind === kind)
                            .map((provider) => (
                                <Provider
                                    key={provider.code}
                                    provider={provider}
                                />
                            ))}
                    </ul>
                </section>
            ))}
        </div>
    );
}

function Provider({ provider }: { provider: AiProvider }) {
    const t = useT();
    const { errors: pageErrors } = usePage().props;
    const problem = pageErrors[provider.code];

    return (
        <li className="grid gap-4 p-5">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap items-center gap-2">
                    <h3 className="font-semibold">{provider.name}</h3>
                    {provider.is_active && <Badge>{t('In use')}</Badge>}
                    {!provider.is_configured && (
                        <Badge variant="outline">{t('No API key')}</Badge>
                    )}
                </div>
                <div className="flex gap-2">
                    {provider.is_configured && (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() =>
                                router.post(
                                    check(provider.code),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            {t('Test the key')}
                        </Button>
                    )}
                    {!provider.is_active && provider.is_configured && (
                        <Button
                            size="sm"
                            onClick={() =>
                                router.put(
                                    activate(provider.code),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            {t('Use this')}
                        </Button>
                    )}
                </div>
            </div>
            {!provider.is_configured && (
                <p className="text-sm text-muted-foreground">
                    {t(
                        'Add :name to the .env file on the server. Keys are never entered or shown here.',
                        { name: provider.env_name },
                    )}
                </p>
            )}
            {problem && (
                <p role="alert" className="text-sm font-medium text-die">
                    {problem}
                </p>
            )}
            <Form
                {...updateProvider.form(provider.code)}
                key={JSON.stringify([provider.model, provider.prices])}
                options={{ preserveScroll: true }}
                className="flex flex-wrap items-end gap-3"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-1.5">
                            <Label htmlFor={`${provider.code}-model`}>
                                {t('Model')}
                            </Label>
                            <Input
                                id={`${provider.code}-model`}
                                name="model"
                                defaultValue={provider.model}
                                className="w-56"
                            />
                        </div>
                        {Object.entries(provider.prices).map(
                            ([name, price]) => (
                                <div key={name} className="grid gap-1.5">
                                    <Label htmlFor={`${provider.code}-${name}`}>
                                        {t(priceLabels[name])}
                                    </Label>
                                    <Input
                                        id={`${provider.code}-${name}`}
                                        name={name}
                                        type="number"
                                        min={0}
                                        step="any"
                                        defaultValue={price}
                                        className="w-44"
                                    />
                                </div>
                            ),
                        )}
                        <Button
                            size="sm"
                            variant="secondary"
                            disabled={processing}
                            className="h-9"
                        >
                            {t('Save')}
                        </Button>
                        <InputError
                            message={Object.values(errors)[0]}
                            className="w-full"
                        />
                    </>
                )}
            </Form>
        </li>
    );
}

AiSettings.layout = {
    breadcrumbs: [{ title: 'AI settings', href: settings() }],
};
