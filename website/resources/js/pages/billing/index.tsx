import { Head, Link, router } from '@inertiajs/react';
import PaymentBadge from '@/components/billing/payment-badge';
import QuotaNote from '@/components/conversation/quota-note';
import Pager from '@/components/pager';
import { Button } from '@/components/ui/button';
import { useFormatDate, useFormatDay, useMoney, useT } from '@/lib/i18n';
import { pricing } from '@/routes';
import { cancel, checkout, index } from '@/routes/billing';
import { show } from '@/routes/billing/payments';
import type {
    Paginated,
    Payment,
    QuotaSummary,
    SubscriptionOverview,
} from '@/types';

type Props = {
    subscription: SubscriptionOverview;
    quota: QuotaSummary;
    payments: Paginated<Payment>;
};

export default function BillingIndex({ subscription, quota, payments }: Props) {
    const t = useT();
    const day = useFormatDay();
    const { plan, next } = subscription;
    const isSuspended = subscription.status === 'suspended';
    const isFromStore =
        subscription.source !== null && subscription.source !== 'web';

    return (
        <div className="grid gap-10">
            <Head title={t('Plan and payments')} />
            <h1 className="text-2xl font-semibold tracking-tight">
                {t('Plan and payments')}
            </h1>

            <section className="flex flex-wrap items-end justify-between gap-6 rounded-2xl bg-accent p-6 text-accent-foreground">
                <div className="grid gap-1">
                    <h2 className="text-xl font-semibold">
                        {t(':plan plan', { plan: plan.name })}
                    </h2>
                    {subscription.is_paid && (
                        <p>
                            {isSuspended
                                ? t(
                                      'Suspended. The paid features are closed. Contact us if you think this is a mistake.',
                                  )
                                : t(
                                      subscription.is_auto_renewing
                                          ? 'Renews on :date'
                                          : 'Active until :date',
                                      { date: day(subscription.ends_at) },
                                  )}
                        </p>
                    )}
                    {next && (
                        <p>
                            {t('After that: :plan until :date', {
                                plan: next.plan.name,
                                date: day(subscription.paid_until),
                            })}
                        </p>
                    )}
                    <div className="mt-1 text-sm">
                        <QuotaNote quota={quota} />
                    </div>
                </div>
                {!isFromStore && (
                    <div className="flex flex-wrap gap-2">
                        {subscription.is_paid && !next && !isSuspended && (
                            <Button asChild>
                                <Link href={checkout(plan.code)}>
                                    {t('Add 1 month')}
                                </Link>
                            </Button>
                        )}
                        <Button
                            variant={
                                subscription.is_paid ? 'outline' : 'default'
                            }
                            asChild
                        >
                            <Link href={pricing()}>
                                {subscription.is_paid
                                    ? t('Change plan')
                                    : t('See plans')}
                            </Link>
                        </Button>
                    </div>
                )}
            </section>

            {isFromStore && <StorePlan subscription={subscription} />}

            {subscription.is_paid && !isSuspended && !isFromStore && (
                <section className="grid max-w-prose justify-items-start gap-3">
                    <h2 className="text-lg font-semibold">{t('Reminders')}</h2>
                    <p>
                        {subscription.is_canceled
                            ? t(
                                  'You will not be reminded. Your plan simply ends on :date.',
                                  { date: day(subscription.paid_until) },
                              )
                            : t(
                                  'Your plan is never renewed automatically. We remind you 7, 3, and 1 day before it ends.',
                              )}
                    </p>
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() =>
                            router.put(
                                cancel(),
                                { canceled: !subscription.is_canceled },
                                { preserveScroll: true },
                            )
                        }
                    >
                        {subscription.is_canceled
                            ? t('Remind me again')
                            : t('Do not renew')}
                    </Button>
                </section>
            )}

            <PaymentHistory payments={payments} />
        </div>
    );
}

/** Paket dari aplikasi diatur di Google Play, bukan di sini. */
function StorePlan({ subscription }: { subscription: SubscriptionOverview }) {
    const t = useT();
    const day = useFormatDay();

    return (
        <section className="grid max-w-prose justify-items-start gap-3">
            <h2 className="text-lg font-semibold">
                {t('Bought in Google Play')}
            </h2>
            {subscription.status === 'past_due' && (
                <p className="font-medium text-destructive">
                    {t(
                        'Google Play could not charge you. Update your payment method there before :date to keep your access.',
                        { date: day(subscription.ends_at) },
                    )}
                </p>
            )}
            {subscription.renews_as && (
                <p>
                    {t('From the next renewal you have the :plan plan.', {
                        plan: subscription.renews_as.name,
                    })}
                </p>
            )}
            <p>
                {t(
                    'Google Play charges you and renews this plan. Change or cancel it there; it also works here until it ends.',
                )}
            </p>
            <Button variant="outline" size="sm" asChild>
                <a
                    href="https://play.google.com/store/account/subscriptions"
                    target="_blank"
                    rel="noreferrer"
                >
                    {t('Open Google Play')}
                </a>
            </Button>
        </section>
    );
}

function PaymentHistory({ payments }: { payments: Paginated<Payment> }) {
    const t = useT();
    const money = useMoney();
    const formatDate = useFormatDate();

    return (
        <section className="grid gap-4">
            <h2 className="text-lg font-semibold">{t('Payments')}</h2>
            {payments.data.length === 0 ? (
                <p className="text-muted-foreground">
                    {t('You have not paid for anything yet.')}
                </p>
            ) : (
                <ul className="divide-y overflow-hidden rounded-lg border">
                    {payments.data.map((payment) => (
                        <li key={payment.id}>
                            <Link
                                href={show(payment.id)}
                                className="flex flex-wrap items-center justify-between gap-x-6 gap-y-1 px-4 py-3 hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset"
                            >
                                <span>
                                    <span className="block font-medium">
                                        {t(':plan plan', {
                                            plan: payment.plan.name,
                                        })}
                                    </span>
                                    <span className="block text-sm text-muted-foreground">
                                        {formatDate(payment.created_at)}
                                    </span>
                                </span>
                                <span className="flex items-center gap-4">
                                    <PaymentBadge status={payment.status} />
                                    <span className="font-medium tabular-nums">
                                        {money(
                                            payment.amount,
                                            payment.currency,
                                        )}
                                    </span>
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
            <Pager page={payments} />
        </section>
    );
}

BillingIndex.layout = {
    breadcrumbs: [{ title: 'Plan and payments', href: index() }],
};
