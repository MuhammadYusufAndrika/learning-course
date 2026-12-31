import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PageBand from '@/components/page-band';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { clock, useFormatDay, useMoney, useT } from '@/lib/i18n';
import { pricing } from '@/routes';
import { pay } from '@/routes/billing';
import type { PurchaseQuote } from '@/types';

export default function Checkout({
    quote,
    isAvailable,
}: {
    quote: PurchaseQuote;
    isAvailable: boolean;
}) {
    const t = useT();
    const money = useMoney();
    const day = useFormatDay();
    const { errors } = usePage().props;
    const [processing, setProcessing] = useState(false);
    // Klik ganda dan percobaan ulang memakai tagihan yang sama.
    const [requestId] = useState(() => crypto.randomUUID());
    const rows = [
        [t('Plan'), quote.plan.name],
        [
            t('Period'),
            t(':start to :end', {
                start: day(quote.starts_at),
                end: day(quote.ends_at),
            }),
        ],
        [
            t('AI minutes'),
            t(':count minutes', {
                count: Math.floor(quote.plan.ai_quota_seconds / 60),
            }),
        ],
    ];

    return (
        <div className="mx-auto grid w-full max-w-2xl gap-8">
            <Head title={t('Check your order')} />
            <PageBand
                back={{ href: pricing(), label: t('Plans and prices') }}
                title={t('Check your order')}
                mood="think"
            />

            <dl className="grid gap-3 rounded-3xl border-2 border-dashed border-input p-6 text-lg">
                {rows.map(([label, value]) => (
                    <div
                        key={label}
                        className="flex flex-wrap justify-between gap-x-6"
                    >
                        <dt className="text-muted-foreground">{label}</dt>
                        <dd className="font-medium">{value}</dd>
                    </div>
                ))}
                <div className="mt-1 flex items-baseline justify-between gap-6 border-t-2 border-dashed border-input pt-4">
                    <dt className="font-medium">{t('Total')}</dt>
                    <dd className="font-display text-3xl font-extrabold tabular-nums">
                        {money(quote.price, quote.currency)}
                    </dd>
                </div>
            </dl>

            {quote.kind === 'upgrade' && quote.current_plan && (
                <div className="rounded-2xl bg-coral-soft px-5 py-4">
                    <p className="font-medium">
                        {t('Your :plan plan ends right away', {
                            plan: quote.current_plan,
                        })}
                    </p>
                    <p className="mt-1">
                        {t(
                            'You lose the rest of it: access until :date and :time AI minutes. To use them up first, upgrade after that date.',
                            {
                                date: day(quote.forfeited_until),
                                time: clock(quote.forfeited_seconds),
                            },
                        )}
                    </p>
                </div>
            )}
            {quote.kind === 'downgrade' && (
                <p className="rounded-2xl bg-sky-soft px-5 py-4">
                    {t(
                        'You keep the :plan plan until :date. The new plan starts after that.',
                        {
                            plan: quote.current_plan ?? '',
                            date: day(quote.starts_at),
                        },
                    )}
                </p>
            )}

            <div className="grid gap-3">
                {isAvailable ? (
                    <>
                        <Button
                            size="lg"
                            disabled={processing}
                            onClick={() =>
                                router.post(
                                    pay(quote.plan.code),
                                    { request_id: requestId },
                                    {
                                        onStart: () => setProcessing(true),
                                        onFinish: () => setProcessing(false),
                                    },
                                )
                            }
                        >
                            {processing && <Spinner />}
                            {t('Continue to payment')}
                        </Button>
                        <p className="text-muted-foreground">
                            {t(
                                'You choose how to pay on the next page, which belongs to Midtrans. This is a payment for one month and is not repeated automatically.',
                            )}
                        </p>
                    </>
                ) : (
                    <p
                        role="status"
                        className="rounded-2xl bg-sun-soft px-5 py-4"
                    >
                        {t(
                            'Payment is not set up yet, so plans cannot be bought right now.',
                        )}
                    </p>
                )}
                <InputError message={errors.request_id} />
            </div>
        </div>
    );
}
