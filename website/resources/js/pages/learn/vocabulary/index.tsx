import { Form, Head, Link } from '@inertiajs/react';
import { Eye, EyeOff, Layers, Search } from 'lucide-react';
import { useState } from 'react';
import VocabularyItem from '@/components/learn/vocabulary-item';
import Mascot from '@/components/mascot';
import PageBand from '@/components/page-band';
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
    'h-11 rounded-xl border-2 border-input bg-background px-3 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

export default function VocabularyIndex({
    vocabularies,
    filters,
    levels,
    categories,
    stats,
}: Props) {
    const t = useT();
    const [isHidden, setIsHidden] = useState(false);
    const lists = [
        ['', t('All words')],
        ['learned', t('Learned (:count)', { count: stats.learned })],
        ['saved', t('Saved (:count)', { count: stats.saved })],
        ['favorite', t('Favourites')],
    ];

    return (
        <div className="grid gap-8">
            <Head title={t('Vocabulary')} />
            <PageBand
                title={t('Vocabulary')}
                description={t(
                    'Blue is der, red is die, green is das. Learn the colour together with the word.',
                )}
                mood={stats.due > 0 ? 'idle' : 'happy'}
                actions={
                    <>
                        <Button size="lg" variant="ink" asChild>
                            <Link href={cards()}>
                                <Layers />
                                {t('Review (:count)', { count: stats.due })}
                            </Link>
                        </Button>
                        <Button size="lg" variant="paper" asChild>
                            <Link href={cards({ query: { mode: 'practice' } })}>
                                {t('Random practice')}
                            </Link>
                        </Button>
                    </>
                }
            />

            <div>
                <nav
                    aria-label={t('Lists')}
                    className="mb-5 flex flex-wrap gap-2"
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
                            className="rounded-xl bg-muted px-4 py-2 font-display font-semibold hover:bg-tone-soft focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none aria-[current]:bg-tone aria-[current]:text-ink"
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
                    <Button type="submit" variant="outline" className="h-11">
                        <Search />
                        {t('Search')}
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        className="h-11"
                        aria-pressed={isHidden}
                        onClick={() => setIsHidden(!isHidden)}
                    >
                        {isHidden ? <Eye /> : <EyeOff />}
                        {isHidden ? t('Show meanings') : t('Hide meanings')}
                    </Button>
                </Form>

                {vocabularies.data.length === 0 ? (
                    <div className="mt-8 flex flex-wrap items-center gap-6">
                        <Mascot mood="think" />
                        <p className="max-w-sm text-lg">
                            {filters.list === 'learned'
                                ? t(
                                      'Words from lessons you finish appear here.',
                                  )
                                : filters.list === ''
                                  ? t('No words match this search.')
                                  : t('No words in this list yet.')}
                        </p>
                    </div>
                ) : (
                    <ul className="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {vocabularies.data.map((word) => (
                            <VocabularyItem
                                // Menutup lagi semua kartu saat pilihannya diganti.
                                key={`${word.id}:${isHidden}`}
                                word={word}
                                isHidden={isHidden}
                            />
                        ))}
                    </ul>
                )}
            </div>
            <Pager page={vocabularies} />
        </div>
    );
}
