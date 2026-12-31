import { Head, Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import Heading from '@/components/heading';
import { useFormatDate, useT } from '@/lib/i18n';
import { promptNames } from '@/lib/labels';
import { edit, index } from '@/routes/admin/ai/prompts';

type Props = {
    prompts: {
        key: string;
        version: number | null;
        activated_at: string | null;
    }[];
};

export default function AiPrompts({ prompts }: Props) {
    const t = useT();
    const formatDate = useFormatDate();

    return (
        <div className="max-w-4xl p-6">
            <Head title={t('Prompts')} />
            <Heading
                title={t('Prompts')}
                description={t(
                    'Instructions for the AI. A change applies to conversations that start after it.',
                )}
            />
            <ul className="divide-y rounded-lg border">
                {prompts.map((prompt) => (
                    <li key={prompt.key}>
                        <Link
                            href={edit(prompt.key)}
                            className="flex items-center gap-4 px-4 py-3 hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset"
                        >
                            <span className="flex-1 font-medium">
                                {t(promptNames[prompt.key] ?? prompt.key)}
                            </span>
                            <span className="text-sm text-muted-foreground">
                                {t('Version :number', {
                                    number: prompt.version ?? '-',
                                })}{' '}
                                · {formatDate(prompt.activated_at)}
                            </span>
                            <ChevronRight
                                className="size-4 text-muted-foreground"
                                aria-hidden
                            />
                        </Link>
                    </li>
                ))}
            </ul>
        </div>
    );
}

AiPrompts.layout = {
    breadcrumbs: [{ title: 'Prompts', href: index() }],
};
