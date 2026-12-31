import { Form } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { clock, useFormatDate, useT } from '@/lib/i18n';
import { ledgerTypes } from '@/lib/labels';
import { quota as quotaRoute } from '@/routes/admin/users';
import type { AiQuota } from '@/types';

export type LedgerRow = {
    type: string;
    seconds: number;
    balance: number;
    reason: string | null;
    actor: string | null;
    created_at: string;
};

const signed = (seconds: number) =>
    `${seconds < 0 ? '−' : '+'}${clock(Math.abs(seconds))}`;

/** Sisa kuota AI seorang pengguna, riwayatnya, dan koreksi oleh admin. */
export default function QuotaPanel({
    userId,
    quota,
    ledger,
    canAdjust,
}: {
    userId: string;
    quota: Pick<AiQuota, 'available_seconds' | 'granted_seconds'>;
    ledger: LedgerRow[];
    canAdjust: boolean;
}) {
    const t = useT();
    const formatDate = useFormatDate();
    const [requestId, setRequestId] = useState(() => crypto.randomUUID());

    return (
        <section className="space-y-4">
            <Heading
                variant="small"
                title={t('AI minutes')}
                description={t(':left of :total left', {
                    left: clock(quota.available_seconds),
                    total: clock(quota.granted_seconds),
                })}
            />
            {canAdjust && (
                <Form
                    {...quotaRoute.form(userId)}
                    transform={(data) => ({ ...data, request_id: requestId })}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    onSuccess={() => setRequestId(crypto.randomUUID())}
                    className="flex flex-wrap items-end gap-3"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-1.5">
                                <Label htmlFor="minutes">
                                    {t('Minutes to add')}
                                </Label>
                                <Input
                                    id="minutes"
                                    name="minutes"
                                    type="number"
                                    min={-600}
                                    max={600}
                                    required
                                    className="w-32"
                                />
                            </div>
                            <div className="grid flex-1 gap-1.5">
                                <Label htmlFor="reason">{t('Reason')}</Label>
                                <Input
                                    id="reason"
                                    name="reason"
                                    maxLength={255}
                                    required
                                    className="min-w-56"
                                />
                            </div>
                            <Button variant="secondary" disabled={processing}>
                                {t('Change')}
                            </Button>
                            <p className="w-full text-sm text-muted-foreground">
                                {t(
                                    'A negative number takes minutes away. The change is recorded in the audit log.',
                                )}
                            </p>
                            <InputError
                                message={errors.minutes ?? errors.reason}
                                className="w-full"
                            />
                        </>
                    )}
                </Form>
            )}
            {ledger.length > 0 && (
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b bg-muted/50 text-muted-foreground">
                            <tr>
                                <th className="px-4 py-2 font-medium">
                                    {t('Time')}
                                </th>
                                <th className="px-4 py-2 font-medium">
                                    {t('Action')}
                                </th>
                                <th className="px-4 py-2 text-right font-medium">
                                    {t('Minutes')}
                                </th>
                                <th className="px-4 py-2 text-right font-medium">
                                    {t('Left')}
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {ledger.map((row, i) => (
                                <tr key={i}>
                                    <td className="px-4 py-2 whitespace-nowrap">
                                        {formatDate(row.created_at)}
                                    </td>
                                    <td className="px-4 py-2">
                                        {t(ledgerTypes[row.type] ?? row.type)}
                                        {row.reason &&
                                            `: ${row.reason} (${row.actor})`}
                                    </td>
                                    <td className="px-4 py-2 text-right tabular-nums">
                                        {signed(row.seconds)}
                                    </td>
                                    <td className="px-4 py-2 text-right tabular-nums">
                                        {clock(row.balance)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </section>
    );
}
