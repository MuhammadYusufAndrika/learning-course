import { useFormatDate, useT } from '@/lib/i18n';
import type { AuditRow } from '@/types';

const show = (value: Record<string, unknown> | null) =>
    value === null
        ? ''
        : Object.entries(value)
              .map(
                  ([key, item]) =>
                      `${key}: ${Array.isArray(item) ? item.join(', ') : String(item)}`,
              )
              .join('; ');

export default function AuditTable({ rows }: { rows: AuditRow[] }) {
    const t = useT();
    const formatDate = useFormatDate();

    if (rows.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                {t('No activity recorded yet.')}
            </p>
        );
    }

    return (
        <div className="overflow-x-auto rounded-lg border">
            <table className="w-full text-left text-sm">
                <thead className="border-b bg-muted/50 text-muted-foreground">
                    <tr>
                        {['Time', 'Actor', 'Action', 'Subject', 'Changed'].map(
                            (head) => (
                                <th
                                    key={head}
                                    className="px-4 py-2 font-medium"
                                >
                                    {t(head)}
                                </th>
                            ),
                        )}
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {rows.map((row) => (
                        <tr key={row.id} className="align-top">
                            <td className="px-4 py-2 whitespace-nowrap">
                                {formatDate(row.created_at)}
                            </td>
                            <td className="px-4 py-2">{row.actor ?? '-'}</td>
                            <td className="px-4 py-2">{row.action}</td>
                            <td className="px-4 py-2">{row.subject ?? '-'}</td>
                            <td className="px-4 py-2 text-muted-foreground">
                                {row.before && (
                                    <div>
                                        <del>{show(row.before)}</del>
                                    </div>
                                )}
                                {show(row.after)}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
