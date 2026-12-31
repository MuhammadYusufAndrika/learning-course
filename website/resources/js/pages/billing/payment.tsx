import { Head, Link, router } from '@inertiajs/react';
import type { VisitOptions } from '@inertiajs/core';
import { useEffect, useState } from 'react';
import type { Mood } from '@/components/mascot';
import PageBand from '@/components/page-band';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useFormatDate, useMoney, useT } from '@/lib/i18n';
import { paymentMethods, purchaseKinds } from '@/lib/labels';
import type { Tone } from '@/lib/tones';
import { cn } from '@/lib/utils';
import { checkout, index } from '@/routes/billing';
import { verify } from '@/routes/billing/payments';
import { index as conversation } from '@/routes/learn/conversation';
import type { Payment, PaymentStatus } from '@/types';

/** Berapa kali halaman bertanya sendiri sebelum pengguna perlu menekan tombol. */
const CHECKS = 24;

const messages: Record<PaymentStatus, [string, string]> = {
    pending: [
        'Waiting for your payment',
        'This page updates by itself once the payment arrives. You can also close it: we let you know.',
    ],
    paid: ['Payment received', 'Thank you.'],
    failed: [
        'The payment was not accepted',
        'Your plan has not changed. You can try again or use another payment method.',
    ],
    canceled: [
        'The payment was canceled',
        'Your plan has not changed. You can start again at any time.',
    ],
    expired: [
        'This bill has expired',
        'It was not paid in time. Your plan has not changed.',
    ],
    partially_refunded: [
        'Part of the money was sent back',
        'Your plan does not change.',
    ],
    refunded: [
        'The money was sent back',
        'The plan from this payment has ended.',
    ],
};

/** Warna dan raut maskot untuk tiap status. */
const looks: Partial<Record<PaymentStatus, [Tone, Mood]>> &
    Record<'failed', [Tone, Mood]> = {
    pending: ['tone-sun', 'think'],
    paid: ['tone-mint', 'happy'],
    failed: ['tone-coral', 'oops'],
};

export default function PaymentPage({ payment }: { payment: Payment }) {
    const t = useT();
    const money = useMoney();
    const formatDate = useFormatDate();
    const { isChecking, check } = useStatusChecks(payment);
    const [title, text] = messages[payment.status];
    const [tone, mood] = looks[payment.status] ?? looks.failed;
    const canRetry = ['failed', 'canceled', 'expired'].includes(payment.status);
    const rows = [
        [t('Order number'), payment.order_id],
        [t('Plan'), payment.plan.name],
        [t('Type'), t(purchaseKinds[payment.kind])],
        [t('Amount'), money(payment.amount, payment.currency)],
        payment.refunded_amount > 0 && [
            t('Refunded'),
            money(payment.refunded_amount, payment.currency),
        ],
        payment.method && [
            t('Payment method'),
            t(paymentMethods[payment.method] ?? payment.method),
        ],
        [t('Created'), formatDate(payment.created_at)],
        payment.paid_at
            ? [t('Paid'), formatDate(payment.paid_at)]
            : [t('Pay before'), formatDate(payment.expires_at)],
    ].filter(Boolean) as [string, string][];

    return (
        <div className={cn(tone, 'mx-auto grid w-full max-w-2xl gap-8')}>
            <Head title={t(title)} />
            <div role="status">
                <PageBand
                    back={{ href: index(), label: t('Plan and payments') }}
                    title={t(title)}
                    mood={mood}
                    description={
                        payment.status === 'paid'
                            ? payment.kind === 'new' ||
                              payment.kind === 'upgrade'
                                ? t('Your :plan plan is active now.', {
                                      plan: payment.plan.name,
                                  })
                                : t(
                                      'The new period starts when your current one ends.',
                                  )
                            : t(text)
                    }
                />
            </div>

            <div className="flex flex-wrap items-center gap-3">
                {payment.status === 'pending' && (
                    <>
                        {payment.checkout_url && (
                            <Button asChild>
                                <a href={payment.checkout_url}>
                                    {t('Open the payment page')}
                                </a>
                            </Button>
                        )}
                        <Button
                            variant="outline"
                            disabled={isChecking}
                            onClick={check}
                        >
                            {isChecking && <Spinner />}
                            {t('Check again')}
                        </Button>
                    </>
                )}
                {payment.status === 'paid' && (
                    <Button asChild>
                        <Link href={conversation()}>
                            {t('Talk with an AI tutor')}
                        </Link>
                    </Button>
                )}
                {canRetry && (
                    <Button asChild>
                        <Link href={checkout(payment.plan.code)}>
                            {t('Try again')}
                        </Link>
                    </Button>
                )}
            </div>

            <dl className="grid gap-3 rounded-3xl border-2 border-dashed border-input p-6 text-lg">
                {rows.map(([label, value]) => (
                    <div
                        key={label}
                        className="flex flex-wrap justify-between gap-x-6"
                    >
                        <dt className="text-muted-foreground">{label}</dt>
                        <dd className="font-medium break-all">{value}</dd>
                    </div>
                ))}
            </dl>
        </div>
    );
}

/** Meminta server bertanya ke Midtrans, tanpa memindahkan pengguna dari halaman ini. */
const askServer = (id: string, options: VisitOptions = {}) =>
    router.post(
        verify(id),
        {},
        {
            async: true,
            showProgress: false,
            preserveScroll: true,
            preserveState: true,
            ...options,
        },
    );

/** Memeriksa berkala selama tagihan masih menunggu dan halaman terlihat. */
function useStatusChecks(payment: Payment) {
    const [isChecking, setIsChecking] = useState(false);
    const isPending = payment.status === 'pending';
    const check = () =>
        askServer(payment.id, {
            onStart: () => setIsChecking(true),
            onFinish: () => setIsChecking(false),
        });

    useEffect(() => {
        if (!isPending) {
            return;
        }

        // Yang kembali dari Midtrans biasanya sudah membayar, jadi langsung diperiksa.
        askServer(payment.id);

        let left = CHECKS;
        const timer = setInterval(() => {
            if (document.hidden) {
                return;
            }

            askServer(payment.id);
            left -= 1;

            if (left === 0) {
                clearInterval(timer);
            }
        }, 5000);

        return () => clearInterval(timer);
    }, [isPending, payment.id]);

    return { isChecking, check };
}
