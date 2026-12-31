import { Head } from '@inertiajs/react';
import GrammarContent from '@/components/learn/grammar-content';
import PageBand from '@/components/page-band';
import { useT } from '@/lib/i18n';
import { index } from '@/routes/learn/grammar';
import type { GrammarTopic } from '@/types';

export default function GrammarShow({ topic }: { topic: GrammarTopic }) {
    const t = useT();

    return (
        <article className="mx-auto grid max-w-4xl gap-10">
            <Head title={topic.title} />
            <PageBand
                back={{ href: index(), label: t('Grammar') }}
                title={topic.title}
                description={t('Level :level', { level: topic.level ?? '' })}
                mood="idle"
            />
            <GrammarContent topic={topic} />
        </article>
    );
}
