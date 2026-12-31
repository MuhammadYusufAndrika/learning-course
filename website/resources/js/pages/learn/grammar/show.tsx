import { Head, Link } from '@inertiajs/react';
import GrammarContent from '@/components/learn/grammar-content';
import { useT } from '@/lib/i18n';
import { index } from '@/routes/learn/grammar';
import type { GrammarTopic } from '@/types';

export default function GrammarShow({ topic }: { topic: GrammarTopic }) {
    const t = useT();

    return (
        <article className="grid gap-8">
            <Head title={topic.title} />
            <header>
                <p className="text-sm text-muted-foreground">
                    <Link
                        href={index()}
                        className="underline-offset-4 hover:underline"
                    >
                        {t('Grammar')}
                    </Link>
                    {' · '}
                    {topic.level}
                </p>
                <h1 className="mt-1 text-3xl font-semibold tracking-tight">
                    {topic.title}
                </h1>
            </header>
            <GrammarContent topic={topic} />
        </article>
    );
}
