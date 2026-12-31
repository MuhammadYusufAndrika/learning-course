import { Form, Head } from '@inertiajs/react';
import { selectClass } from '@/components/admin/data-table';
import SubscriptionTable from '@/components/admin/subscription-table';
import type { SubscriptionRow } from '@/components/admin/subscription-table';
import Heading from '@/components/heading';
import Pager from '@/components/pager';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useT } from '@/lib/i18n';
import { subscriptionStatuses } from '@/lib/labels';
import { index } from '@/routes/admin/subscriptions';
import type { Paginated, PlanName } from '@/types';

type Props = {
    subscriptions: Paginated<SubscriptionRow>;
    filters: { search: string; status: string; plan: string };
    statuses: string[];
    plans: PlanName[];
};

export default function Subscriptions({
    subscriptions,
    filters,
    statuses,
    plans,
}: Props) {
    const t = useT();

    return (
        <div className="space-y-4 p-6">
            <Head title={t('Subscriptions')} />
            <Heading
                title={t('Subscriptions')}
                description={t('One row is one paid month.')}
            />
            <Form {...index.form()} className="flex flex-wrap gap-2">
                <Input
                    name="search"
                    type="search"
                    defaultValue={filters.search}
                    aria-label={t('Name or email')}
                    placeholder={t('Name or email')}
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
                            {t(subscriptionStatuses[status] ?? status)}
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
                <Button type="submit" variant="secondary">
                    {t('Filter')}
                </Button>
            </Form>
            <SubscriptionTable rows={subscriptions.data} />
            <Pager page={subscriptions} />
        </div>
    );
}

Subscriptions.layout = {
    breadcrumbs: [{ title: 'Subscriptions', href: index() }],
};
