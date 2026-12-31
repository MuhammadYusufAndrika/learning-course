import { Head, Link, usePage } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import PlanFeatures from '@/components/billing/plan-features';
import PageBand from '@/components/page-band';
import { Button } from '@/components/ui/button';
import { useFormatDay, useMoney, useT } from '@/lib/i18n';
import { toneAt } from '@/lib/tones';
import { cn } from '@/lib/utils';
import { classes, register } from '@/routes';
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

const questions = [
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
];

export default function Pricing({ plans, subscription, options }: Props) {
    const t = useT();
    const money = useMoney();
    const day = useFormatDay();
    const { auth } = usePage().props;
    const canBuy = auth.permissions.includes('learning.use');

    const reason = () => {
        if (subscription?.status === 'suspended') {
            return t('Your subscription is suspended.');
        }

        return subscription && subscription.source !== 'web'
            ? t('Change your plan in Google Play.')
            : t('Your next month is already paid.');
    };

    return (
        <>
            <Head title={t('Plans and prices')} />
            <PageBand
                title={t('Plans and prices')}
                description={t(
                    'You pay for one month at a time. Nothing is charged automatically, so you decide each month whether to go on.',
                )}
                mood="idle"
            >
                <p className="mt-3 max-w-prose text-lg">
                    {t('These plans are for learning on your own in the app.')}{' '}
                    <Link
                        href={classes()}
                        className="font-semibold underline underline-offset-4"
                    >
                        {t('See classes with a BPI tutor')}
                    </Link>
                </p>
                {subscription?.is_paid && (
                    <p className="mt-4 w-fit rounded-xl bg-white px-4 py-2.5">
                        {t('You have the :plan plan until :date.', {
                            plan: subscription.plan.name,
                            date: day(subscription.ends_at),
                        })}{' '}
                        <Link
                            href={billing()}
                            className="font-semibold underline underline-offset-4"
                        >
                            {t('Plan and payments')}
                        </Link>
                    </p>
                )}
            </PageBand>

            <ul className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {plans.map((plan, i) => {
                    const isCurrent =
                        canBuy && subscription?.plan.code === plan.code;
                    const kind = options?.[plan.code] ?? null;

                    return (
                        <li
                            key={plan.code}
                            className={cn(
                                toneAt(i),
                                'flex flex-col overflow-hidden rounded-3xl border-2',
                                isCurrent && 'border-foreground',
                            )}
                        >
                            <div className="bg-tone px-5 pt-4 pb-5 text-ink">
                                <h2 className="flex min-h-8 flex-wrap items-center justify-between gap-x-3 text-xl font-bold">
                                    {plan.name}
                                    {isCurrent && (
                                        <span className="rounded-lg bg-white px-2 py-0.5 font-sans text-sm font-semibold">
                                            {t('Your plan')}
                                        </span>
                                    )}
                                </h2>
                                <p className="mt-3 font-display text-3xl leading-none font-extrabold tracking-tight tabular-nums">
                                    {money(plan.price, plan.currency)}
                                </p>
                                <p className="mt-1 min-h-6">
                                    {plan.price > 0 && t('per month')}
                                </p>
                            </div>
                            <div className="flex flex-1 flex-col gap-6 p-5">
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
                                                <Link
                                                    href={checkout(plan.code)}
                                                >
                                                    {t(actions[kind], {
                                                        plan: plan.name,
                                                    })}
                                                </Link>
                                            </Button>
                                        ) : (
                                            <p className="text-sm text-muted-foreground">
                                                {reason()}
                                            </p>
                                        ))
                                    )}
                                </div>
                            </div>
                        </li>
                    );
                })}
            </ul>

            <section className="mt-16 max-w-3xl">
                <h2 className="text-3xl font-extrabold tracking-tight">
                    {t('Good to know before you pay')}
                </h2>
                <div className="mt-5 grid gap-3">
                    {questions.map(([question, answer]) => (
                        <details
                            key={question}
                            className="group rounded-2xl border-2 open:border-tone open:bg-tone-soft"
                        >
                            <summary className="flex cursor-pointer list-none items-center justify-between gap-4 rounded-2xl px-5 py-4 font-display text-lg font-semibold hover:text-tone-strong focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none [&::-webkit-details-marker]:hidden">
                                {t(question)}
                                <ChevronDown
                                    className="size-5 shrink-0 transition-transform group-open:rotate-180"
                                    aria-hidden
                                />
                            </summary>
                            <p className="px-5 pb-5 text-lg">{t(answer)}</p>
                        </details>
                    ))}
                </div>
            </section>
        </>
    );
}
