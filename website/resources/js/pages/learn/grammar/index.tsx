import { Head, Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import PageBand from '@/components/page-band';
import { useT } from '@/lib/i18n';
import { levelTone } from '@/lib/tones';
import { index as learn } from '@/routes/learn';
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
        <div className="grid gap-10">
            <Head title={t('Grammar')} />
            <PageBand
                back={{ href: learn(), label: t('Learn') }}
                title={t('Grammar')}
                description={
                    topics.length === 0
                        ? t('No grammar topics yet.')
                        : t('One short page per topic, with examples to hear.')
                }
                mood="think"
            />
            {levels.map((level) => (
                <section key={level} className={levelTone(level)}>
                    <h2 className="mb-4 w-fit rounded-xl bg-tone px-4 py-1 text-2xl font-extrabold text-ink">
                        {level}
                    </h2>
                    <ul className="grid gap-x-3 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                        {topics
                            .filter((topic) => topic.level === level)
                            .map((topic) => (
                                <li key={topic.id}>
                                    <Link
                                        href={show(topic.id)}
                                        className="flex h-full press items-center justify-between gap-3 rounded-2xl border-2 bg-card px-5 py-4 font-display text-lg leading-snug font-semibold hover:border-tone-strong hover:[--edge:var(--tone-strong)] focus-visible:ring-3 focus-visible:ring-ring focus-visible:outline-none"
                                    >
                                        {topic.title}
                                        <ChevronRight
                                            className="size-5 shrink-0 text-tone-strong"
                                            aria-hidden
                                        />
                                    </Link>
                                </li>
                            ))}
                    </ul>
                </section>
            ))}
        </div>
    );
}
