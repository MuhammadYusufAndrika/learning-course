import { Head, Link } from '@inertiajs/react';
import TransactionTable from '@/components/admin/transaction-table';
import type { TransactionRow } from '@/components/admin/transaction-table';
import Heading from '@/components/heading';
import { useDollars, useDuration, useMoney, useT } from '@/lib/i18n';
import { overview } from '@/routes/admin';
import { index as transactions } from '@/routes/admin/transactions';

type Props = {
    stats: { total: number; active: number; new: number; suspended: number };
    subscribers: number | null;
    payments: {
        revenue: number;
        success_rate: number | null;
        needs_review: number;
        open_refunds: number;
        recent: TransactionRow[];
    } | null;
    ai: { cost: number; seconds: number } | null;
    courseCompletion: number | null;
};

export default function Overview({
    stats,
    subscribers,
    payments,
    ai,
    courseCompletion,
}: Props) {
    const t = useT();
    const money = useMoney();
    const dollars = useDollars();
    const duration = useDuration();
    const items: [string, string | number][] = [
        ['Total users', stats.total],
        ['Active in 30 days', stats.active],
        ['New in 7 days', stats.new],
        ['Suspended', stats.suspended],
        ...(subscribers === null
            ? []
            : [['Paying users', subscribers] as [string, number]]),
        ...(payments === null
            ? []
            : ([
                  [
                      'Paid on the web in 30 days',
                      money(payments.revenue, 'IDR'),
                  ],
                  [
                      'Bills paid in 30 days',
                      payments.success_rate === null
                          ? '-'
                          : `${payments.success_rate}%`,
                  ],
              ] as [string, string][])),
        ...(ai === null
            ? []
            : ([
                  ['AI talk time in 30 days', duration(ai.seconds)],
                  ['AI cost in 30 days', dollars(ai.cost)],
              ] as [string, string][])),
        [
            'Started courses that were finished',
            courseCompletion === null ? '-' : `${courseCompletion}%`,
        ],
    ];

    return (
        <div className="space-y-10 p-6">
            <Head title={t('Overview')} />
            <section>
                <Heading title={t('Overview')} />
                <dl className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    {items.map(([label, value]) => (
                        <div key={label} className="rounded-lg border p-4">
                            <dt className="text-sm text-muted-foreground">
                                {t(label)}
                            </dt>
                            <dd className="mt-1 text-2xl font-semibold">
                                {value}
                            </dd>
                        </div>
                    ))}
                </dl>
            </section>
            {payments && (
                <section className="space-y-3">
                    <div className="flex flex-wrap items-baseline justify-between gap-3">
                        <h2 className="font-semibold">
                            {t('Recent transactions')}
                        </h2>
                        <p className="flex gap-4 text-sm">
                            {payments.needs_review > 0 && (
                                <Link
                                    href={transactions({
                                        query: { review: 1 },
                                    })}
                                    className="font-medium text-die underline underline-offset-4"
                                >
                                    {t(':count need a check', {
                                        count: payments.needs_review,
                                    })}
                                </Link>
                            )}
                            <Link
                                href={transactions()}
                                className="font-medium underline underline-offset-4"
                            >
                                {payments.open_refunds > 0
                                    ? t(':count refunds to decide', {
                                          count: payments.open_refunds,
                                      })
                                    : t('See all')}
                            </Link>
                        </p>
                    </div>
                    <TransactionTable rows={payments.recent} />
                </section>
            )}
        </div>
    );
}

Overview.layout = {
    breadcrumbs: [{ title: 'Overview', href: overview() }],
};
