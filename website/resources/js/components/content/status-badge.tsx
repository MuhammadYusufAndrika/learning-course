import { Badge } from '@/components/ui/badge';
import { useT } from '@/lib/i18n';
import type { PublishStatus } from '@/types';

const labels: Record<PublishStatus, string> = {
    draft: 'Draft',
    published: 'Published',
    archived: 'Archived',
};

export default function StatusBadge({
    status,
}: {
    status: PublishStatus | null;
}) {
    const t = useT();

    return status === null ? null : (
        <Badge
            variant={
                status === 'published'
                    ? 'default'
                    : status === 'draft'
                      ? 'secondary'
                      : 'outline'
            }
        >
            {t(labels[status])}
        </Badge>
    );
}
