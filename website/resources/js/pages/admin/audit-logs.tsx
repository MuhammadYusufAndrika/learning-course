import { Head } from '@inertiajs/react';
import AuditTable from '@/components/audit-table';
import Heading from '@/components/heading';
import Pager from '@/components/pager';
import { useT } from '@/lib/i18n';
import { auditLogs } from '@/routes/admin';
import type { AuditRow, Paginated } from '@/types';

export default function AuditLogs({ logs }: { logs: Paginated<AuditRow> }) {
    const t = useT();

    return (
        <div className="space-y-4 p-6">
            <Head title={t('Audit log')} />
            <Heading title={t('Audit log')} />
            <AuditTable rows={logs.data} />
            <Pager page={logs} />
        </div>
    );
}

AuditLogs.layout = {
    breadcrumbs: [{ title: 'Audit log', href: auditLogs() }],
};
