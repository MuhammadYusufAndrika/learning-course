import { Link } from '@inertiajs/react';
import DataTable, { cell } from '@/components/admin/data-table';
import { useFormatDate, useT } from '@/lib/i18n';
import { subscriptionStatuses } from '@/lib/labels';
import { show } from '@/routes/admin/subscriptions';

export type SubscriptionRow = {
    id: string;
    user: { id: string; name: string; email: string };
    plan: string;
    status: string;
    starts_at: string;
    ends_at: string;
};

export default function SubscriptionTable({
    rows,
    showUser = true,
}: {
    rows: SubscriptionRow[];
    showUser?: boolean;
}) {
    const t = useT();
    const formatDate = useFormatDate();

    return (
        <DataTable
            heads={[
                ...(showUser ? ['User'] : []),
                'Plan',
                'Status',
                'Starts',
                'Ends',
            ]}
            empty={rows.length === 0 && t('No subscriptions found.')}
        >
            {rows.map((row) => (
                <tr key={row.id}>
                    {showUser && (
                        <td className={cell}>
                            {row.user.name}
                            <div className="text-muted-foreground">
                                {row.user.email}
                            </div>
                        </td>
                    )}
                    <td className={cell}>
                        <Link
                            href={show(row.id)}
                            className="font-medium underline-offset-4 hover:underline"
                        >
                            {row.plan}
                        </Link>
                    </td>
                    <td className={cell}>
                        {t(subscriptionStatuses[row.status] ?? row.status)}
                    </td>
                    <td className={`${cell} whitespace-nowrap`}>
                        {formatDate(row.starts_at)}
                    </td>
                    <td className={`${cell} whitespace-nowrap`}>
                        {formatDate(row.ends_at)}
                    </td>
                </tr>
            ))}
        </DataTable>
    );
}
