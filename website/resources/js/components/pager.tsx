import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import type { Paginated } from '@/types';

export default function Pager({ page }: { page: Paginated<unknown> }) {
    const t = useT();

    if (page.last_page <= 1) {
        return null;
    }

    return (
        <nav className="flex items-center justify-between gap-4 text-sm">
            <span className="text-muted-foreground">
                {t('Page :current of :last', {
                    current: page.current_page,
                    last: page.last_page,
                })}
            </span>
            <div className="flex gap-2">
                {page.prev_page_url && (
                    <Button size="sm" variant="outline" asChild>
                        <Link href={page.prev_page_url}>{t('Previous')}</Link>
                    </Button>
                )}
                {page.next_page_url && (
                    <Button size="sm" variant="outline" asChild>
                        <Link href={page.next_page_url}>{t('Next')}</Link>
                    </Button>
                )}
            </div>
        </nav>
    );
}
