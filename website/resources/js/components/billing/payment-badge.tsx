import { Badge } from '@/components/ui/badge';
import { useT } from '@/lib/i18n';
import { paymentStatuses } from '@/lib/labels';

export default function PaymentBadge({ status }: { status: string }) {
    const t = useT();

    return (
        <Badge
            variant={
                status === 'paid'
                    ? 'default'
                    : status === 'pending'
                      ? 'secondary'
                      : 'outline'
            }
        >
            {t(paymentStatuses[status] ?? status)}
        </Badge>
    );
}
