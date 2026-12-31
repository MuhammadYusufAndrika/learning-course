import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import StatusBadge from '@/components/content/status-badge';
import Heading from '@/components/heading';
import Pager from '@/components/pager';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useFormatDate, useT } from '@/lib/i18n';
import { create, edit, index } from '@/routes/admin/content';
import type { ContentRow, Paginated } from '@/types';

type Props = {
    type: string;
    singular: string;
    plural: string;
    rows: Paginated<ContentRow>;
    filters: { search: string; level: string; status: string };
    levels: { value: string; label: string }[] | null;
    hasStatus: boolean;
    canCreate: boolean;
};

const selectClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

export default function ContentIndex({
    type,
    singular,
    plural,
    rows,
    filters,
    levels,
    hasStatus,
    canCreate,
}: Props) {
    const t = useT();
    const formatDate = useFormatDate();

    return (
        <div className="space-y-4 p-6">
            <Head title={plural} />
            <div className="flex flex-wrap items-start justify-between gap-4">
                <Heading title={plural} />
                {canCreate && (
                    <Button asChild>
                        <Link href={create(type)}>
                            <Plus />
                            {t('Add :name', { name: singular })}
                        </Link>
                    </Button>
                )}
            </div>

            <Form
                key={type}
                {...index.form(type)}
                className="flex flex-wrap gap-2"
            >
                <Input
                    name="search"
                    type="search"
                    defaultValue={filters.search}
                    aria-label={t('Search')}
                    placeholder={t('Search')}
                    className="w-full sm:w-64"
                />
                {levels && (
                    <select
                        name="level"
                        defaultValue={filters.level}
                        aria-label={t('Level')}
                        className={selectClass}
                    >
                        <option value="">{t('All levels')}</option>
                        {levels.map((level) => (
                            <option key={level.value} value={level.value}>
                                {level.label}
                            </option>
                        ))}
                    </select>
                )}
                {hasStatus && (
                    <select
                        name="status"
                        defaultValue={filters.status}
                        aria-label={t('Status')}
                        className={selectClass}
                    >
                        <option value="">{t('All statuses')}</option>
                        <option value="draft">{t('Draft')}</option>
                        <option value="published">{t('Published')}</option>
                        <option value="archived">{t('Archived')}</option>
                    </select>
                )}
                <Button type="submit" variant="secondary">
                    {t('Filter')}
                </Button>
            </Form>

            {rows.data.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    {t('Nothing here yet, or nothing matches the filter.')}
                </p>
            ) : (
                <ul className="divide-y rounded-lg border">
                    {rows.data.map((row) => (
                        <li
                            key={row.id}
                            className="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3"
                        >
                            <div className="min-w-0 flex-1 basis-60">
                                <Link
                                    href={edit([type, row.id])}
                                    className="font-medium underline-offset-4 hover:underline"
                                >
                                    {row.title}
                                </Link>
                                <p className="truncate text-sm text-muted-foreground">
                                    {row.detail}
                                </p>
                            </div>
                            <StatusBadge status={row.status} />
                            <span className="text-sm text-muted-foreground">
                                {formatDate(row.updated_at)}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
            <Pager page={rows} />
        </div>
    );
}

ContentIndex.layout = {
    breadcrumbs: [{ title: 'Learning content', href: index('courses') }],
};
