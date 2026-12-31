import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import DataTable, { cell } from '@/components/admin/data-table';
import type { TransactionRow } from '@/components/admin/transaction-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFormatDate, useMoney, useT } from '@/lib/i18n';
import {
    paymentMethods,
    paymentProblems,
    paymentStatuses,
    purchaseKinds,
    refundStatuses,
} from '@/lib/labels';
import { approve, complete, reject } from '@/routes/admin/refunds';
import { show as subscription } from '@/routes/admin/subscriptions';
import { check, index, reprocess } from '@/routes/admin/transactions';
import { store as requestRefund } from '@/routes/admin/transactions/refunds';

type Transaction = TransactionRow & {
    kind: string;
    provider: string;
    provider_transaction_id: string | null;
    expires_at: string;
    subscription_id: string | null;
    refundable: number;
    refunds_automatically: boolean;
};

type RefundRow = {
    id: string;
    amount: number;
    reason: string;
    status: string;
    is_manual: boolean;
    error: string | null;
    requested_by: string | null;
    decided_by: string | null;
    created_at: string;
    processed_at: string | null;
};

type Webhook = {
    id: number;
    event: string;
    status: string;
    attempts: number;
    error: string | null;
    received_at: string;
    processed_at: string | null;
};

type Props = {
    transaction: Transaction;
    refunds: RefundRow[];
    webhooks: Webhook[];
};

const problemHelp: Record<string, string> = {
    challenge:
        'Accept or deny the card in the Midtrans dashboard. The plan starts by itself after that.',
    mismatch:
        'The amount at Midtrans is not the amount of this bill, so no plan was activated. Compare both before you do anything.',
    chargeback:
        'The bank took the money back from Midtrans. The plan is still open: decide whether to suspend it.',
    gateway_error:
        'Midtrans did not give us a payment page. The user was not charged.',
};

const webhookStatuses: Record<string, string> = {
    received: 'Waiting',
    processed: 'Processed',
    ignored: 'Ignored',
    failed: 'Failed',
};

export default function TransactionShow({
    transaction,
    refunds,
    webhooks,
}: Props) {
    const t = useT();
    const formatDate = useFormatDate();
    const money = useMoney();
    const { errors, auth } = usePage().props;
    const can = (permission: string) => auth.permissions.includes(permission);
    const amount = (value: number) => money(value, transaction.currency);
    const facts: [string, React.ReactNode][] = [
        [
            'Status',
            t(paymentStatuses[transaction.status] ?? transaction.status),
        ],
        ['Amount', amount(transaction.amount)],
        ['Refunded', amount(transaction.refunded_amount)],
        ['Plan', `${transaction.plan} (${t(purchaseKinds[transaction.kind])})`],
        [
            'Payment method',
            transaction.method
                ? t(paymentMethods[transaction.method] ?? transaction.method)
                : '-',
        ],
        ['Created', formatDate(transaction.created_at)],
        ['Paid', formatDate(transaction.paid_at)],
        ['Pay before', formatDate(transaction.expires_at)],
        [
            'Subscription',
            transaction.subscription_id && can('subscriptions.view') ? (
                <Link
                    href={subscription(transaction.subscription_id)}
                    className="underline underline-offset-4"
                >
                    {t('Open')}
                </Link>
            ) : (
                '-'
            ),
        ],
        ['ID at Midtrans', transaction.provider_transaction_id ?? '-'],
    ];

    return (
        <div className="max-w-5xl space-y-10 p-6">
            <Head title={transaction.order_id} />
            <section>
                <Heading
                    title={transaction.order_id}
                    description={`${transaction.user.name}, ${transaction.user.email}`}
                />
                {transaction.problem && (
                    <div className="mb-6 rounded-lg border border-die/40 px-4 py-3 text-sm">
                        <p className="font-medium">
                            {t(paymentProblems[transaction.problem])}
                        </p>
                        <p className="mt-1">
                            {t(problemHelp[transaction.problem])}
                        </p>
                    </div>
                )}
                <dl className="grid grid-cols-2 gap-x-8 gap-y-4 text-sm md:grid-cols-4">
                    {facts.map(([label, value]) => (
                        <div key={label}>
                            <dt className="text-muted-foreground">
                                {t(label)}
                            </dt>
                            <dd className="mt-0.5 font-medium break-words">
                                {value}
                            </dd>
                        </div>
                    ))}
                </dl>
                <Button
                    variant="outline"
                    className="mt-6"
                    onClick={() =>
                        router.post(
                            check(transaction.id),
                            {},
                            { preserveScroll: true },
                        )
                    }
                >
                    {t('Ask Midtrans for the status')}
                </Button>
                <InputError message={errors.check} className="mt-2" />
            </section>

            <section className="space-y-4">
                <Heading
                    variant="small"
                    title={t('Refunds')}
                    description={
                        transaction.refunds_automatically ||
                        transaction.method === null
                            ? undefined
                            : t(
                                  'Midtrans cannot send money back for this payment method. Send it yourself, then mark the refund as sent.',
                              )
                    }
                />
                {refunds.length > 0 && (
                    <ul className="divide-y rounded-lg border text-sm">
                        {refunds.map((refund) => (
                            <Refund
                                key={refund.id}
                                refund={refund}
                                amount={amount(refund.amount)}
                                isAutomatic={transaction.refunds_automatically}
                                canDecide={can('refunds.approve')}
                            />
                        ))}
                    </ul>
                )}
                {can('refunds.request') && transaction.refundable > 0 ? (
                    <Form
                        {...requestRefund.form(transaction.id)}
                        key={transaction.refundable}
                        options={{ preserveScroll: true }}
                        className="flex flex-wrap items-end gap-3"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="amount">
                                        {t('Amount in rupiah')}
                                    </Label>
                                    <Input
                                        id="amount"
                                        name="amount"
                                        type="number"
                                        min={1}
                                        max={transaction.refundable}
                                        defaultValue={transaction.refundable}
                                        required
                                        className="w-40"
                                    />
                                </div>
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
                                    variant="secondary"
                                    disabled={processing}
                                >
                                    {t('Request a refund')}
                                </Button>
                                <p className="w-full text-sm text-muted-foreground">
                                    {t(
                                        'A full refund ends the plan at once. With a partial refund the plan stays open.',
                                    )}
                                </p>
                                <InputError
                                    message={errors.amount ?? errors.reason}
                                    className="w-full"
                                />
                            </>
                        )}
                    </Form>
                ) : (
                    refunds.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            {t('There is nothing to refund.')}
                        </p>
                    )
                )}
            </section>

            <section className="space-y-3">
                <Heading
                    variant="small"
                    title={t('Messages from Midtrans')}
                    description={t(
                        'They only trigger a check. The status always comes from Midtrans itself.',
                    )}
                />
                <DataTable
                    heads={['Received', 'Event', 'Status', '']}
                    empty={
                        webhooks.length === 0 &&
                        t('No messages yet. We also ask Midtrans ourselves.')
                    }
                >
                    {webhooks.map((webhook) => (
                        <tr key={webhook.id}>
                            <td className={`${cell} whitespace-nowrap`}>
                                {formatDate(webhook.received_at)}
                            </td>
                            <td className={cell}>{webhook.event}</td>
                            <td className={cell}>
                                {t(webhookStatuses[webhook.status])}
                                {webhook.error && (
                                    <div className="text-muted-foreground">
                                        {webhook.error}
                                    </div>
                                )}
                            </td>
                            <td className={`${cell} text-right`}>
                                {webhook.processed_at === null && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            router.post(
                                                reprocess({
                                                    transaction: transaction.id,
                                                    event: webhook.id,
                                                }),
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        {t('Process again')}
                                    </Button>
                                )}
                            </td>
                        </tr>
                    ))}
                </DataTable>
            </section>
        </div>
    );
}

function Refund({
    refund,
    amount,
    isAutomatic,
    canDecide,
}: {
    refund: RefundRow;
    amount: string;
    isAutomatic: boolean;
    canDecide: boolean;
}) {
    const t = useT();
    const formatDate = useFormatDate();
    const isOpen = ['requested', 'failed'].includes(refund.status);
    const people = [
        refund.requested_by &&
            t('requested by :name', { name: refund.requested_by }),
        refund.decided_by && t('decided by :name', { name: refund.decided_by }),
        refund.is_manual && t('sent by hand'),
    ].filter(Boolean);

    return (
        <li className="flex flex-wrap items-center justify-between gap-4 px-4 py-3">
            <div>
                <p className="font-medium">
                    {amount} · {t(refundStatuses[refund.status])}
                </p>
                <p>{refund.reason}</p>
                <p className="text-muted-foreground">
                    {[formatDate(refund.created_at), ...people].join(', ')}
                </p>
                {refund.error && <p className="text-die">{refund.error}</p>}
            </div>
            {isOpen && canDecide && (
                <div className="flex gap-2">
                    <Confirm
                        trigger={
                            isAutomatic
                                ? t('Send money back')
                                : t('Mark as sent')
                        }
                        title={
                            isAutomatic
                                ? t('Send :amount back?', { amount })
                                : t('Did you send :amount yourself?', {
                                      amount,
                                  })
                        }
                        description={
                            isAutomatic
                                ? t(
                                      'Midtrans returns the money to the user. This cannot be undone.',
                                  )
                                : t(
                                      'Only confirm after the transfer has left your bank. A full refund ends the plan.',
                                  )
                        }
                        onConfirm={() =>
                            router.put(
                                isAutomatic
                                    ? approve(refund.id)
                                    : complete(refund.id),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    />
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() =>
                            router.put(
                                reject(refund.id),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        {t('Reject')}
                    </Button>
                </div>
            )}
        </li>
    );
}

function Confirm({
    trigger,
    title,
    description,
    onConfirm,
}: {
    trigger: string;
    title: string;
    description: string;
    onConfirm: () => void;
}) {
    const t = useT();

    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button size="sm">{trigger}</Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>
                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button variant="secondary">{t('Cancel')}</Button>
                    </DialogClose>
                    <DialogClose asChild>
                        <Button onClick={onConfirm}>{trigger}</Button>
                    </DialogClose>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

TransactionShow.layout = {
    breadcrumbs: [{ title: 'Transactions', href: index() }],
};
