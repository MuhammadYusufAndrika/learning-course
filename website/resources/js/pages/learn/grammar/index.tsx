import { Head, Link } from '@inertiajs/react';
import { useT } from '@/lib/i18n';
import { show } from '@/routes/learn/grammar';
import type { GrammarTopic } from '@/types';

export default function GrammarIndex({
    topics,
}: {
    topics: Pick<GrammarTopic, 'id' | 'title' | 'level'>[];
}) {
    const t = useT();
    const levels = [...new Set(topics.map((topic) => topic.level))];

    return (
        <div className="grid gap-8">
            <Head title={t('Grammar')} />
            <h1 className="text-2xl font-semibold tracking-tight">
                {t('Grammar')}
            </h1>
            {topics.length === 0 && (
                <p className="text-muted-foreground">
                    {t('No grammar topics yet.')}
                </p>
            )}
            {levels.map((level) => (
                <section key={level}>
                    <h2 className="mb-3 text-lg font-semibold">{level}</h2>
                    <ul className="divide-y overflow-hidden rounded-lg border">
                        {topics
                            .filter((topic) => topic.level === level)
                            .map((topic) => (
                                <li key={topic.id}>
                                    <Link
                                        href={show(topic.id)}
                                        className="block px-4 py-3 font-medium hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset"
                                    >
                                        {topic.title}
                                    </Link>
                                </li>
                            ))}
                    </ul>
                </section>
            ))}
        </div>
    );
}
