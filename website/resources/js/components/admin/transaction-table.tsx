import { Link } from '@inertiajs/react';
import DataTable, { cell } from '@/components/admin/data-table';
import PaymentBadge from '@/components/billing/payment-badge';
import { useFormatDate, useMoney, useT } from '@/lib/i18n';
import { paymentMethods, paymentProblems } from '@/lib/labels';
import { show } from '@/routes/admin/transactions';

export type TransactionRow = {
    id: string;
    order_id: string;
    user: { id: string; name: string; email: string };
    plan: string;
    amount: number;
    refunded_amount: number;
    currency: string;
    status: string;
    method: string | null;
    problem: string | null;
    created_at: string;
    paid_at: string | null;
};

export default function TransactionTable({ rows }: { rows: TransactionRow[] }) {
    const t = useT();
    const formatDate = useFormatDate();
    const money = useMoney();

    return (
        <DataTable
            heads={['Order', 'User', 'Plan', '>Amount', 'Status', 'Method']}
            empty={rows.length === 0 && t('No transactions found.')}
        >
            {rows.map((row) => (
                <tr key={row.id}>
                    <td className={cell}>
                        <Link
                            href={show(row.id)}
                            title={row.order_id}
                            className="font-medium whitespace-nowrap underline-offset-4 hover:underline"
                        >
                            {formatDate(row.created_at)}
                        </Link>
                        {/* Delapan huruf terakhir cukup untuk mencari; nomor lengkap ada di halaman rincian. */}
                        <div className="text-muted-foreground">
                            …{row.order_id.slice(-8)}
                        </div>
                    </td>
                    <td className={cell}>
                        {row.user.name}
                        <div className="text-muted-foreground">
                            {row.user.email}
                        </div>
                    </td>
                    <td className={cell}>{row.plan}</td>
                    <td
                        className={`${cell} text-right whitespace-nowrap tabular-nums`}
                    >
                        {money(row.amount, row.currency)}
                        {row.refunded_amount > 0 && (
                            <div className="text-muted-foreground">
                                {t('Refunded')}:{' '}
                                {money(row.refunded_amount, row.currency)}
                            </div>
                        )}
                    </td>
                    <td className={cell}>
                        <PaymentBadge status={row.status} />
                        {row.problem && (
                            <div className="mt-1 text-die">
                                {t(paymentProblems[row.problem] ?? row.problem)}
                            </div>
                        )}
                    </td>
                    <td className={cell}>
                        {row.method
                            ? t(paymentMethods[row.method] ?? row.method)
                            : '-'}
                    </td>
                </tr>
            ))}
        </DataTable>
    );
}
