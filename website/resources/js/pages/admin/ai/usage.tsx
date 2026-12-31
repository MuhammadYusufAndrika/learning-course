import { Head, Link, usePage } from '@inertiajs/react';
import DayChart from '@/components/day-chart';
import Heading from '@/components/heading';
import RangeNav from '@/components/range-nav';
import {
    useDollars,
    useDuration,
    useFormatDate,
    useNumber,
    useT,
} from '@/lib/i18n';
import { aiPurposes } from '@/lib/labels';
import { usage } from '@/routes/admin/ai';
import { show as showUser } from '@/routes/admin/users';
import type { DailyCost } from '@/types';

type Props = {
    range: number;
    ranges: number[];
    today: { cost: number; limit: number };
    totals: {
        cost: number;
        voice_seconds: number;
        completed: number;
        failed: number;
    };
    days: DailyCost[];
    models: {
        provider: string;
        model: string;
        purpose: string;
        requests: number;
        seconds: number;
        tokens: number;
        cost: number;
    }[];
    users: { id: string; name: string; seconds: number; cost: number }[];
    problems: {
        id: string;
        user: string | null;
        created_at: string;
        reason: 'not_connected' | 'not_closed' | 'no_feedback';
        error: string | null;
        provider_session: string | null;
    }[];
};

const reasons = {
    not_connected: 'Did not connect',
    not_closed: 'Closing was not confirmed. Compare it with the bill.',
    no_feedback: 'No feedback could be made',
};

export default function AiUsage({
    range,
    ranges,
    today,
    totals,
    days,
    models,
    users,
    problems,
}: Props) {
    const t = useT();
    const dollars = useDollars();
    const duration = useDuration();
    const formatDate = useFormatDate();
    const { permissions } = usePage().props.auth;
    const count = useNumber();
    const facts = [
        [
            'Today',
            dollars(today.cost),
            today.limit > 0
                ? t('Warning at :amount', { amount: dollars(today.limit) })
                : t('No warning limit is set'),
        ],
        ['Cost in this period', dollars(totals.cost), ''],
        ['Time talked', duration(totals.voice_seconds), ''],
        [
            'Conversations',
            count(totals.completed),
            t(':count did not connect', { count: totals.failed }),
        ],
    ];

    return (
        <div className="max-w-6xl space-y-10 p-6">
            <Head title={t('Usage and cost')} />
            <div>
                <Heading
                    title={t('Usage and cost')}
                    description={t(
                        'Estimates from the prices in AI settings. The bill of each provider is final.',
                    )}
                />
                <RangeNav
                    range={range}
                    ranges={ranges}
                    href={(days) => usage({ query: { days } }).url}
                />
            </div>

            <dl className="grid grid-cols-2 gap-x-8 gap-y-6 lg:grid-cols-4">
                {facts.map(([label, value, note]) => (
                    <div key={label}>
                        <dt className="text-sm text-muted-foreground">
                            {t(label)}
                        </dt>
                        <dd className="mt-1 text-2xl font-semibold">{value}</dd>
                        {note && (
                            <dd className="text-sm text-muted-foreground">
                                {note}
                            </dd>
                        )}
                    </div>
                ))}
            </dl>

            <section>
                <h2 className="mb-5 font-semibold">{t('Cost per day')}</h2>
                <DayChart
                    days={days.map((day) => ({
                        date: day.date,
                        value: day.cost,
                    }))}
                    format={dollars}
                    label={t('Cost')}
                    minimumTop={0.01}
                />
            </section>

            <section>
                <h2 className="mb-3 font-semibold">{t('By model')}</h2>
                {models.length === 0 ? (
                    <Empty />
                ) : (
                    <Table
                        heads={[
                            'Model',
                            'Used for',
                            'Requests',
                            'Time',
                            'Tokens',
                            'Cost',
                        ]}
                        rows={models.map((row) => [
                            `${row.provider} · ${row.model}`,
                            t(aiPurposes[row.purpose] ?? row.purpose),
                            count(row.requests),
                            row.seconds > 0 ? duration(row.seconds) : '-',
                            row.tokens > 0 ? count(row.tokens) : '-',
                            dollars(row.cost),
                        ])}
                        numbersFrom={2}
                    />
                )}
            </section>

            <section>
                <h2 className="mb-3 font-semibold">
                    {t('Users with the highest cost')}
                </h2>
                {users.length === 0 ? (
                    <Empty />
                ) : (
                    <Table
                        heads={['User', 'Time', 'Cost']}
                        rows={users.map((user) => [
                            permissions.includes('users.view') ? (
                                <Link
                                    href={showUser(user.id)}
                                    className="underline underline-offset-4"
                                >
                                    {user.name}
                                </Link>
                            ) : (
                                user.name
                            ),
                            duration(user.seconds),
                            dollars(user.cost),
                        ])}
                        numbersFrom={1}
                    />
                )}
            </section>

            <section>
                <h2 className="mb-3 font-semibold">{t('Problems')}</h2>
                {problems.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('No problems in this period.')}
                    </p>
                ) : (
                    <Table
                        heads={['Time', 'User', 'Problem', 'Details']}
                        rows={problems.map((row) => [
                            formatDate(row.created_at),
                            row.user ?? '-',
                            t(reasons[row.reason]),
                            [row.error, row.provider_session]
                                .filter(Boolean)
                                .join(' · ') || '-',
                        ])}
                    />
                )}
            </section>
        </div>
    );
}

function Empty() {
    const t = useT();

    return (
        <p className="text-sm text-muted-foreground">
            {t('Nothing was used in this period.')}
        </p>
    );
}

function Table({
    heads,
    rows,
    numbersFrom = heads.length,
}: {
    heads: string[];
    rows: React.ReactNode[][];
    numbersFrom?: number;
}) {
    const t = useT();
    const align = (column: number) =>
        column >= numbersFrom ? 'text-right tabular-nums' : '';

    return (
        <div className="overflow-x-auto rounded-lg border">
            <table className="w-full text-left text-sm">
                <thead className="border-b bg-muted/50 text-muted-foreground">
                    <tr>
                        {heads.map((head, i) => (
                            <th
                                key={head}
                                className={`px-4 py-2 font-medium ${align(i)}`}
                            >
                                {t(head)}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {rows.map((row, i) => (
                        <tr key={i} className="align-top">
                            {row.map((cell, column) => (
                                <td
                                    key={column}
                                    className={`px-4 py-2 ${align(column)}`}
                                >
                                    {cell}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

AiUsage.layout = {
    breadcrumbs: [{ title: 'Usage and cost', href: usage() }],
};
