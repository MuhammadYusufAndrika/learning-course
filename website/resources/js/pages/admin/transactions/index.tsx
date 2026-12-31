import { Form, Head, Link, usePage } from '@inertiajs/react';
import { selectClass } from '@/components/admin/data-table';
import TransactionTable from '@/components/admin/transaction-table';
import type { TransactionRow } from '@/components/admin/transaction-table';
import Heading from '@/components/heading';
import Pager from '@/components/pager';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useMoney, useT } from '@/lib/i18n';
import { paymentStatuses, refundStatuses } from '@/lib/labels';
import { exportMethod, index, show } from '@/routes/admin/transactions';
import type { Paginated, PlanName } from '@/types';

type Props = {
    transactions: Paginated<TransactionRow>;
    filters: {
        search: string;
        status: string;
        plan: string;
        from: string;
        to: string;
        review: boolean;
    };
    statuses: string[];
    plans: PlanName[];
    openRefunds: {
        id: string;
        transaction_id: string;
        user: string;
        amount: number;
        currency: string;
        status: string;
    }[];
    isConfigured: boolean;
    isProduction: boolean;
};

export default function Transactions({
    transactions,
    filters,
    statuses,
    plans,
    openRefunds,
    isConfigured,
    isProduction,
}: Props) {
    const t = useT();
    const money = useMoney();
    const { permissions } = usePage().props.auth;
    const query = Object.fromEntries(
        Object.entries(filters)
            .filter(([, value]) => value)
            .map(([name, value]) => [name, value === true ? '1' : value]),
    ) as Record<string, string>;

    return (
        <div className="space-y-6 p-6">
            <Head title={t('Transactions')} />
            <div className="flex flex-wrap items-start justify-between gap-4">
                <Heading
                    title={t('Transactions')}
                    description={
                        isConfigured
                            ? isProduction
                                ? t('Midtrans, real payments')
                                : t('Midtrans Sandbox, test payments only')
                            : undefined
                    }
                />
                {permissions.includes('transactions.export') && (
                    <Button variant="outline" asChild>
                        <a href={exportMethod.url({ query })}>
                            {t('Export to CSV')}
                        </a>
                    </Button>
                )}
            </div>
            {!isConfigured && (
                <p className="rounded-lg border px-4 py-3 text-sm">
                    {t(
                        'Midtrans is not set up, so nobody can pay. Add MIDTRANS_SERVER_KEY to the .env file on the server. Keys are never entered or shown here.',
                    )}
                </p>
            )}

            {openRefunds.length > 0 && (
                <section className="space-y-3">
                    <h2 className="font-semibold">{t('Open refunds')}</h2>
                    <ul className="divide-y rounded-lg border text-sm">
                        {openRefunds.map((refund) => (
                            <li key={refund.id}>
                                <Link
                                    href={show(refund.transaction_id)}
                                    className="flex flex-wrap justify-between gap-x-6 px-4 py-2 hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset"
                                >
                                    <span className="font-medium">
                                        {refund.user}
                                    </span>
                                    <span>
                                        {money(refund.amount, refund.currency)}{' '}
                                        ({t(refundStatuses[refund.status])})
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            <Form
                {...index.form()}
                className="flex flex-wrap items-center gap-2"
            >
                <Input
                    name="search"
                    type="search"
                    defaultValue={filters.search}
                    aria-label={t('Order, name, or email')}
                    placeholder={t('Order, name, or email')}
                    className="w-full sm:w-64"
                />
                <select
                    name="status"
                    defaultValue={filters.status}
                    aria-label={t('Status')}
                    className={selectClass}
                >
                    <option value="">{t('All statuses')}</option>
                    {statuses.map((status) => (
                        <option key={status} value={status}>
                            {t(paymentStatuses[status] ?? status)}
                        </option>
                    ))}
                </select>
                <select
                    name="plan"
                    defaultValue={filters.plan}
                    aria-label={t('Plan')}
                    className={selectClass}
                >
                    <option value="">{t('All plans')}</option>
                    {plans.map((plan) => (
                        <option key={plan.code} value={plan.code}>
                            {plan.name}
                        </option>
                    ))}
                </select>
                <Input
                    name="from"
                    type="date"
                    defaultValue={filters.from}
                    aria-label={t('From date')}
                    className="w-auto"
                />
                <Input
                    name="to"
                    type="date"
                    defaultValue={filters.to}
                    aria-label={t('To date')}
                    className="w-auto"
                />
                <label className="flex items-center gap-2 px-1 text-sm">
                    <input
                        type="checkbox"
                        name="review"
                        value="1"
                        defaultChecked={filters.review}
                        className="size-4 accent-primary"
                    />
                    {t('Needs a check')}
                </label>
                <Button type="submit" variant="secondary">
                    {t('Filter')}
                </Button>
            </Form>
            <TransactionTable rows={transactions.data} />
            <Pager page={transactions} />
        </div>
    );
}

Transactions.layout = {
    breadcrumbs: [{ title: 'Transactions', href: index() }],
};
