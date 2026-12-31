import { Head, Link } from '@inertiajs/react';
import DataTable, { cell } from '@/components/admin/data-table';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { useMoney, useT } from '@/lib/i18n';
import { create, edit, index } from '@/routes/admin/plans';
import type { AdminPlan } from '@/types';

export default function Plans({
    plans,
}: {
    plans: (AdminPlan & { subscribers: number })[];
}) {
    const t = useT();
    const money = useMoney();

    return (
        <div className="space-y-4 p-6">
            <Head title={t('Plans')} />
            <div className="flex items-start justify-between gap-4">
                <Heading
                    title={t('Plans')}
                    description={t(
                        'Changes only count for new purchases. Running months keep what was bought.',
                    )}
                />
                <Button asChild className="shrink-0">
                    <Link href={create()}>{t('New plan')}</Link>
                </Button>
            </div>
            <DataTable
                heads={[
                    'Name',
                    '>Price per month',
                    '>AI minutes',
                    '>Paying users',
                    'For sale',
                ]}
                empty={false}
            >
                {plans.map((plan) => (
                    <tr key={plan.code}>
                        <td className={cell}>
                            <Link
                                href={edit(plan.code)}
                                className="font-medium underline-offset-4 hover:underline"
                            >
                                {plan.name}
                            </Link>
                            <div className="text-muted-foreground">
                                {t('Version :version', {
                                    version: plan.version,
                                })}
                            </div>
                        </td>
                        <td className={`${cell} text-right tabular-nums`}>
                            {money(plan.price, plan.currency)}
                        </td>
                        <td className={`${cell} text-right tabular-nums`}>
                            {plan.quota_minutes}
                        </td>
                        <td className={`${cell} text-right tabular-nums`}>
                            {plan.is_free ? '-' : plan.subscribers}
                        </td>
                        <td className={cell}>
                            {plan.is_free
                                ? t('Always available')
                                : t(plan.is_active ? 'Yes' : 'No')}
                        </td>
                    </tr>
                ))}
            </DataTable>
        </div>
    );
}

Plans.layout = {
    breadcrumbs: [{ title: 'Plans', href: index() }],
};
