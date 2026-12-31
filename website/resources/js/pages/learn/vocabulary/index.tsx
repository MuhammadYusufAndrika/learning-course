import { Form, Head, Link } from '@inertiajs/react';
import VocabularyItem from '@/components/learn/vocabulary-item';
import Pager from '@/components/pager';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useT } from '@/lib/i18n';
import { cards, index } from '@/routes/learn/vocabulary';
import type { Paginated, Vocabulary, VocabularyStats } from '@/types';

type Props = {
    vocabularies: Paginated<Vocabulary>;
    filters: { search: string; level: string; category: string; list: string };
    levels: string[];
    categories: { slug: string; name: string }[];
    stats: VocabularyStats;
};

const selectClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

export default function VocabularyIndex({
    vocabularies,
    filters,
    levels,
    categories,
    stats,
}: Props) {
    const t = useT();
    const lists = [
        ['', t('All words')],
        ['learned', t('Learned (:count)', { count: stats.learned })],
        ['saved', t('Saved (:count)', { count: stats.saved })],
        ['favorite', t('Favourites')],
    ];

    return (
        <div className="grid gap-8">
            <Head title={t('Vocabulary')} />
            <div className="flex flex-wrap items-center justify-between gap-4">
                <h1 className="text-2xl font-semibold tracking-tight">
                    {t('Vocabulary')}
                </h1>
                <div className="flex flex-wrap gap-2">
                    <Button
                        asChild
                        variant={stats.due > 0 ? 'default' : 'outline'}
                    >
                        <Link href={cards()}>
                            {t('Review (:count)', { count: stats.due })}
                        </Link>
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href={cards({ query: { mode: 'practice' } })}>
                            {t('Random practice')}
                        </Link>
                    </Button>
                </div>
            </div>

            <div>
                <nav
                    aria-label={t('Lists')}
                    className="mb-4 flex flex-wrap gap-1"
                >
                    {lists.map(([value, label]) => (
                        <Link
                            key={value}
                            href={index({
                                query: { ...filters, list: value },
                            })}
                            aria-current={
                                filters.list === value ? 'page' : undefined
                            }
                            className="rounded-md px-3 py-1.5 text-sm font-medium text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-[current]:bg-accent aria-[current]:text-accent-foreground"
                        >
                            {label}
                        </Link>
                    ))}
                </nav>
                <Form
                    {...index.form()}
                    key={JSON.stringify(filters)}
                    className="flex flex-wrap gap-2"
                >
                    <input type="hidden" name="list" value={filters.list} />
                    <Input
                        name="search"
                        type="search"
                        defaultValue={filters.search}
                        aria-label={t('Search German or Indonesian')}
                        placeholder={t('Search German or Indonesian')}
                        className="w-full sm:w-72"
                    />
                    <select
                        name="level"
                        defaultValue={filters.level}
                        aria-label={t('Level')}
                        className={selectClass}
                    >
                        <option value="">{t('All levels')}</option>
                        {levels.map((level) => (
                            <option key={level}>{level}</option>
                        ))}
                    </select>
                    <select
                        name="category"
                        defaultValue={filters.category}
                        aria-label={t('Category')}
                        className={selectClass}
                    >
                        <option value="">{t('All categories')}</option>
                        {categories.map((category) => (
                            <option key={category.slug} value={category.slug}>
                                {category.name}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" variant="secondary">
                        {t('Search')}
                    </Button>
                </Form>

                {vocabularies.data.length === 0 ? (
                    <p className="mt-6 text-muted-foreground">
                        {filters.list === 'learned'
                            ? t('Words from lessons you finish appear here.')
                            : filters.list === ''
                              ? t('No words match this search.')
                              : t('No words in this list yet.')}
                    </p>
                ) : (
                    <ul className="mt-4 grid gap-x-10 border-t lg:grid-cols-2">
                        {vocabularies.data.map((word) => (
                            <VocabularyItem key={word.id} word={word} />
                        ))}
                    </ul>
                )}
            </div>
            <Pager page={vocabularies} />
        </div>
    );
}
