import { Head, router } from '@inertiajs/react';
import { Check, X } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import Pager from '@/components/pager';
import { Button } from '@/components/ui/button';
import { useFormatDate, useT } from '@/lib/i18n';
import { index, update } from '@/routes/admin/answers';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    exercise: string | null;
    prompt: string | null;
    accepted: string[];
    answer: string;
    submitted_at: string | null;
};

export default function Answers({ answers }: { answers: Paginated<Row> }) {
    const t = useT();

    return (
        <div className="p-6">
            <Head title={t('Answers to check')} />
            <Heading
                title={t('Answers to check')}
                description={t(
                    'Translations and short answers that are not in the answer list yet.',
                )}
            />
            {answers.data.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    {t('Every answer has been checked.')}
                </p>
            ) : (
                <ul className="mb-4 grid gap-4">
                    {answers.data.map((row) => (
                        <AnswerRow key={row.id} row={row} />
                    ))}
                </ul>
            )}
            <Pager page={answers} />
        </div>
    );
}

function AnswerRow({ row }: { row: Row }) {
    const t = useT();
    const formatDate = useFormatDate();
    const [remember, setRemember] = useState(true);
    const grade = (isCorrect: boolean) =>
        router.put(
            update(row.id),
            { is_correct: isCorrect, remember },
            { preserveScroll: true },
        );

    return (
        <li className="grid gap-3 rounded-lg border p-4">
            <p className="text-sm text-muted-foreground">
                {row.exercise} · {formatDate(row.submitted_at)}
            </p>
            <p className="font-medium">{row.prompt}</p>
            <dl className="grid gap-x-4 gap-y-1 text-sm sm:grid-cols-[auto_1fr]">
                <dt className="text-muted-foreground">{t('Student')}</dt>
                <dd lang="de" className="text-base">
                    {row.answer}
                </dd>
                <dt className="text-muted-foreground">{t('Answer list')}</dt>
                <dd lang="de">{row.accepted.join(' / ')}</dd>
            </dl>
            <div className="flex flex-wrap items-center gap-3">
                <Button size="sm" onClick={() => grade(true)}>
                    <Check />
                    {t('Correct')}
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() => grade(false)}
                >
                    <X />
                    {t('Wrong')}
                </Button>
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        className="size-4 accent-primary"
                        checked={remember}
                        onChange={(event) => setRemember(event.target.checked)}
                    />
                    {t('If correct, accept this answer from now on')}
                </label>
            </div>
        </li>
    );
}

Answers.layout = {
    breadcrumbs: [{ title: 'Answers to check', href: index() }],
};
