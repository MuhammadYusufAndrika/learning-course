import { Link } from '@inertiajs/react';
import { clock, useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { pricing } from '@/routes';
import { send } from '@/routes/verification';
import type { AiQuota } from '@/types';

type Props = {
    quota: Pick<AiQuota, 'needs_verification' | 'is_low' | 'available_seconds'>;
};

/** Sisa waktu bicara, dan apa yang bisa dilakukan jika kosong. */
export default function QuotaNote({ quota }: Props) {
    const t = useT();

    if (quota.needs_verification) {
        return (
            <p>
                {t('Confirm your email address to get your free AI minutes.')}{' '}
                <Link
                    href={send()}
                    as="button"
                    className="font-medium underline underline-offset-4"
                >
                    {t('Send the email again')}
                </Link>
            </p>
        );
    }

    return (
        <p className={cn(quota.is_low && 'font-semibold')}>
            <span className="font-semibold tabular-nums">
                {clock(quota.available_seconds)}
            </span>{' '}
            {t('minutes left')}
            {quota.is_low && (
                <>
                    {'. '}
                    <Link
                        href={pricing()}
                        className="font-medium underline underline-offset-4"
                    >
                        {t('Get more minutes')}
                    </Link>
                </>
            )}
        </p>
    );
}
