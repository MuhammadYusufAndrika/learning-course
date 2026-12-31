import { Form, Head, Link, usePage } from '@inertiajs/react';
import DataTable, { cell } from '@/components/admin/data-table';
import type { SubscriptionRow } from '@/components/admin/subscription-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFormatDate, useT } from '@/lib/i18n';
import {
    storeStates,
    subscriptionEvents,
    subscriptionSources,
    subscriptionStatuses,
} from '@/lib/labels';
import { index, status } from '@/routes/admin/subscriptions';
import { show as transaction } from '@/routes/admin/transactions';
import { show as user } from '@/routes/admin/users';

type Props = {
    subscription: SubscriptionRow & {
        plan_version: number;
        source: string;
        canceled_at: string | null;
    };
    payment: { id: string; order_id: string } | null;
    purchase: {
        order_id: string | null;
        state: string;
        is_renewing: boolean;
        is_test: boolean;
        checked_at: string;
    } | null;
    events: {
        type: string;
        to: string;
        actor: string | null;
        reason: string | null;
        created_at: string;
    }[];
};

export default function SubscriptionShow({
    subscription,
    payment,
    purchase,
    events,
}: Props) {
    const t = useT();
    const formatDate = useFormatDate();
    const { permissions } = usePage().props.auth;
    const isSuspended = subscription.status === 'suspended';
    const canChange =
        permissions.includes('plans.manage') &&
        (isSuspended || subscription.status === 'active');
    const facts: [string, React.ReactNode][] = [
        [
            'Status',
            t(subscriptionStatuses[subscription.status] ?? subscription.status),
        ],
        [
            'Plan',
            t(':plan, version :version', {
                plan: subscription.plan,
                version: subscription.plan_version,
            }),
        ],
        [
            'Bought on',
            t(subscriptionSources[subscription.source] ?? subscription.source),
        ],
        ['Starts', formatDate(subscription.starts_at)],
        ['Ends', formatDate(subscription.ends_at)],
        [
            'Payment',
            payment ? (
                <Link
                    href={transaction(payment.id)}
                    className="break-all underline underline-offset-4"
                >
                    {payment.order_id}
                </Link>
            ) : (
                (purchase?.order_id ?? '-')
            ),
        ],
        ['Stopped renewing', formatDate(subscription.canceled_at)],
        ...(purchase
            ? ([
                  [
                      'State in Google Play',
                      [
                          t(storeStates[purchase.state] ?? purchase.state),
                          purchase.is_test && t('test purchase'),
                      ]
                          .filter(Boolean)
                          .join(', '),
                  ],
                  ['Last checked', formatDate(purchase.checked_at)],
              ] as [string, React.ReactNode][])
            : []),
    ];

    return (
        <div className="max-w-4xl space-y-10 p-6">
            <Head title={subscription.user.name} />
            <section>
                <Heading
                    title={subscription.user.name}
                    description={subscription.user.email}
                />
                <dl className="grid grid-cols-2 gap-x-8 gap-y-4 text-sm md:grid-cols-3">
                    {facts.map(([label, value]) => (
                        <div key={label}>
                            <dt className="text-muted-foreground">
                                {t(label)}
                            </dt>
                            <dd className="mt-0.5 font-medium">{value}</dd>
                        </div>
                    ))}
                </dl>
                {permissions.includes('users.view') && (
                    <Link
                        href={user(subscription.user.id)}
                        className="mt-4 inline-block text-sm font-medium underline underline-offset-4"
                    >
                        {t('Open user')}
                    </Link>
                )}
            </section>

            {canChange && (
                <section className="space-y-3">
                    <Heading
                        variant="small"
                        title={
                            isSuspended
                                ? t('Restore subscription')
                                : t('Suspend subscription')
                        }
                        description={t(
                            'While suspended, the paid features and AI minutes are closed. The end date does not move.',
                        )}
                    />
                    <Form
                        {...status.form(subscription.id)}
                        transform={(data) => ({
                            ...data,
                            suspended: !isSuspended,
                        })}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        className="flex flex-wrap items-end gap-3"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid flex-1 gap-1.5">
                                    <Label htmlFor="reason">
                                        {t('Reason')}
                                    </Label>
                                    <Input
                                        id="reason"
                                        name="reason"
                                        maxLength={255}
                                        required
                                        className="min-w-56"
                                    />
                                </div>
                                <Button
                                    variant={
                                        isSuspended ? 'outline' : 'destructive'
                                    }
                                    disabled={processing}
                                >
                                    {isSuspended ? t('Restore') : t('Suspend')}
                                </Button>
                                <InputError
                                    message={errors.reason}
                                    className="w-full"
                                />
                            </>
                        )}
                    </Form>
                </section>
            )}

            <section className="space-y-3">
                <Heading variant="small" title={t('History')} />
                <DataTable
                    heads={['Time', 'What happened', 'By']}
                    empty={false}
                >
                    {events.map((event, i) => (
                        <tr key={i}>
                            <td className={`${cell} whitespace-nowrap`}>
                                {formatDate(event.created_at)}
                            </td>
                            <td className={cell}>
                                {t(
                                    subscriptionEvents[event.type] ??
                                        event.type,
                                )}
                                {event.reason && `: ${event.reason}`}
                            </td>
                            <td className={cell}>
                                {event.actor ?? t('System')}
                            </td>
                        </tr>
                    ))}
                </DataTable>
            </section>
        </div>
    );
}

SubscriptionShow.layout = {
    breadcrumbs: [{ title: 'Subscriptions', href: index() }],
};
