import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useFormatDate, useT } from '@/lib/i18n';
import { promptNames } from '@/lib/labels';
import { activate, index, store } from '@/routes/admin/ai/prompts';
import type { AiPromptVersion } from '@/types';

type Props = {
    promptKey: string;
    placeholders: string[];
    versions: AiPromptVersion[];
};

const states = {
    draft: 'Not used yet',
    active: 'In use',
    retired: 'Used before',
};

export default function AiPrompt({ promptKey, placeholders, versions }: Props) {
    const t = useT();
    const formatDate = useFormatDate();
    const current =
        versions.find((version) => version.status === 'active') ?? versions[0];
    const [content, setContent] = useState(current.content);
    const [error, setError] = useState<string>();
    const [processing, setProcessing] = useState(false);
    const title = t(promptNames[promptKey] ?? promptKey);
    const isUnchanged = versions.some(
        (version) => version.content === content.trim(),
    );

    const save = (makeActive: boolean) =>
        router.post(
            store(promptKey),
            { content, activate: makeActive },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: () => setError(undefined),
                onError: (errors) => setError(errors.content),
            },
        );

    return (
        <div className="max-w-4xl space-y-10 p-6">
            <Head title={title} />
            <section>
                <Heading
                    title={title}
                    description={t(
                        'Saving makes a new version. Older versions stay and can be used again.',
                    )}
                />
                <div className="grid gap-3">
                    <Label htmlFor="content">{t('Instructions')}</Label>
                    <textarea
                        id="content"
                        value={content}
                        onChange={(event) => setContent(event.target.value)}
                        rows={18}
                        spellCheck={false}
                        className="w-full rounded-xl border-2 border-input bg-background px-3 py-2 font-mono text-sm leading-relaxed focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    />
                    <InputError message={error} />
                    {placeholders.length > 0 && (
                        <p className="text-sm text-muted-foreground">
                            {t('Filled in automatically:')}{' '}
                            {placeholders.map((name) => `{${name}}`).join(', ')}
                        </p>
                    )}
                    <div className="flex flex-wrap gap-2">
                        <Button
                            onClick={() => save(true)}
                            disabled={processing || isUnchanged}
                        >
                            {t('Save and use')}
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() => save(false)}
                            disabled={processing || isUnchanged}
                        >
                            {t('Save as a draft')}
                        </Button>
                    </div>
                </div>
            </section>

            <section>
                <Heading variant="small" title={t('Versions')} />
                <ul className="mt-3 divide-y rounded-lg border">
                    {versions.map((version) => (
                        <li
                            key={version.version}
                            className="flex flex-wrap items-center gap-3 px-4 py-3 text-sm"
                        >
                            <span className="font-medium">
                                {t('Version :number', {
                                    number: version.version,
                                })}
                            </span>
                            <Badge
                                variant={
                                    version.status === 'active'
                                        ? 'default'
                                        : 'outline'
                                }
                            >
                                {t(states[version.status])}
                            </Badge>
                            <span className="flex-1 text-muted-foreground">
                                {formatDate(version.created_at)}
                            </span>
                            <Button
                                size="sm"
                                variant="ghost"
                                onClick={() => setContent(version.content)}
                            >
                                {t('Show in the editor')}
                            </Button>
                            {version.status !== 'active' && (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        router.put(
                                            activate([
                                                promptKey,
                                                version.version,
                                            ]),
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    {t('Use this')}
                                </Button>
                            )}
                        </li>
                    ))}
                </ul>
            </section>
        </div>
    );
}

AiPrompt.layout = {
    breadcrumbs: [{ title: 'Prompts', href: index() }],
};
