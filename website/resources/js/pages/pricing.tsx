import { Head, Link, usePage } from '@inertiajs/react';
import PlanFeatures from '@/components/billing/plan-features';
import { Button } from '@/components/ui/button';
import { useFormatDay, useMoney, useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { register } from '@/routes';
import { checkout, index as billing } from '@/routes/billing';
import type { Plan, PurchaseKind, SubscriptionOverview } from '@/types';

type Props = {
    plans: Plan[];
    subscription: SubscriptionOverview | null;
    options: Record<string, PurchaseKind | null> | null;
};

const actions: Record<PurchaseKind, string> = {
    new: 'Choose :plan',
    renewal: 'Add 1 month',
    upgrade: 'Upgrade to :plan',
    downgrade: 'Switch to :plan',
};

export default function Pricing({ plans, subscription, options }: Props) {
    const t = useT();
    const money = useMoney();
    const day = useFormatDay();
    const { auth } = usePage().props;
    const canBuy = auth.permissions.includes('learning.use');

    return (
        <>
            <Head title={t('Plans and prices')} />
            <h1 className="text-3xl font-semibold tracking-tight">
                {t('Plans and prices')}
            </h1>
            <p className="mt-3 max-w-prose text-muted-foreground">
                {t(
                    'You pay for one month at a time. Nothing is charged automatically, so you decide each month whether to go on.',
                )}
            </p>
            {subscription?.is_paid && (
                <p className="mt-6 rounded-lg bg-accent px-4 py-3 text-accent-foreground">
                    {t('You have the :plan plan until :date.', {
                        plan: subscription.plan.name,
                        date: day(subscription.ends_at),
                    })}{' '}
                    <Link
                        href={billing()}
                        className="font-medium underline underline-offset-4"
                    >
                        {t('Plan and payments')}
                    </Link>
                </p>
            )}

            <ul className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {plans.map((plan) => {
                    const isCurrent =
                        canBuy && subscription?.plan.code === plan.code;
                    const kind = options?.[plan.code] ?? null;

                    return (
                        <li
                            key={plan.code}
                            className={cn(
                                'flex flex-col gap-6 rounded-2xl border p-6',
                                isCurrent && 'border-primary',
                            )}
                        >
                            <div>
                                <h2 className="flex flex-wrap items-baseline justify-between gap-x-3 text-lg font-semibold">
                                    {plan.name}
                                    {isCurrent && (
                                        <span className="text-sm font-medium text-primary">
                                            {t('Your plan')}
                                        </span>
                                    )}
                                </h2>
                                <p className="mt-2">
                                    <span className="text-2xl font-semibold tracking-tight tabular-nums">
                                        {money(plan.price, plan.currency)}
                                    </span>
                                    {plan.price > 0 && (
                                        <span className="text-sm text-muted-foreground">
                                            {' '}
                                            / {t('month')}
                                        </span>
                                    )}
                                </p>
                            </div>
                            <PlanFeatures plan={plan} />
                            <div className="mt-auto">
                                {auth.user === null ? (
                                    <Button
                                        asChild
                                        variant={
                                            plan.price === 0
                                                ? 'outline'
                                                : 'default'
                                        }
                                        className="w-full"
                                    >
                                        <Link
                                            href={
                                                plan.price === 0
                                                    ? register()
                                                    : checkout(plan.code)
                                            }
                                        >
                                            {plan.price === 0
                                                ? t('Create account')
                                                : t(actions.new, {
                                                      plan: plan.name,
                                                  })}
                                        </Link>
                                    </Button>
                                ) : (
                                    canBuy &&
                                    plan.price > 0 &&
                                    (kind ? (
                                        <Button
                                            asChild
                                            variant={
                                                kind === 'downgrade'
                                                    ? 'outline'
                                                    : 'default'
                                            }
                                            className="w-full"
                                        >
                                            <Link href={checkout(plan.code)}>
                                                {t(actions[kind], {
                                                    plan: plan.name,
                                                })}
                                            </Link>
                                        </Button>
                                    ) : (
                                        <p className="text-sm text-muted-foreground">
                                            {subscription?.status ===
                                            'suspended'
                                                ? t(
                                                      'Your subscription is suspended.',
                                                  )
                                                : subscription &&
                                                    subscription.source !==
                                                        'web'
                                                  ? t(
                                                        'Change your plan in Google Play.',
                                                    )
                                                  : t(
                                                        'Your next month is already paid.',
                                                    )}
                                        </p>
                                    ))
                                )}
                            </div>
                        </li>
                    );
                })}
            </ul>

            <section className="mt-14 max-w-prose">
                <h2 className="text-xl font-semibold">
                    {t('Good to know before you pay')}
                </h2>
                <dl className="mt-5 grid gap-5">
                    {[
                        [
                            'What happens when the month ends?',
                            'You go back to the Free plan. Your progress, vocabulary, and conversations are kept.',
                        ],
                        [
                            'What if I upgrade in the middle of a month?',
                            'The new plan starts as soon as the payment arrives, for a full month at the full price. The days and AI minutes left on the old plan are lost.',
                        ],
                        [
                            'What if I switch to a smaller plan?',
                            'You pay now, and the smaller plan starts when your current month ends.',
                        ],
                        [
                            'Do unused AI minutes carry over?',
                            'No. Each month starts with a fresh set of minutes.',
                        ],
                    ].map(([question, answer]) => (
                        <div key={question}>
                            <dt className="font-medium">{t(question)}</dt>
                            <dd className="mt-1 text-muted-foreground">
                                {t(answer)}
                            </dd>
                        </div>
                    ))}
                </dl>
            </section>
        </>
    );
}
