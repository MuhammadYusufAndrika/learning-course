import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export const cell = 'px-4 py-2 align-top';

export const selectClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

/** Tabel admin. Judul kolom dengan awalan `>` diratakan ke kanan. */
export default function DataTable({
    heads,
    empty,
    children,
}: {
    heads: string[];
    empty: string | false;
    children: React.ReactNode;
}) {
    const t = useT();

    if (empty) {
        return <p className="text-sm text-muted-foreground">{empty}</p>;
    }

    return (
        <div className="overflow-x-auto rounded-lg border">
            <table className="w-full text-left text-sm">
                <thead className="border-b bg-muted/50 text-muted-foreground">
                    <tr>
                        {heads.map((head) => (
                            <th
                                key={head}
                                className={cn(
                                    'px-4 py-2 font-medium',
                                    head.startsWith('>') && 'text-right',
                                )}
                            >
                                {t(head.replace('>', ''))}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y">{children}</tbody>
            </table>
        </div>
    );
}
