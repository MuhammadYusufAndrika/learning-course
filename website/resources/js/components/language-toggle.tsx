import { router, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { update } from '@/routes/locale';

export default function LanguageToggle() {
    const t = useT();
    const { locale } = usePage().props;

    return (
        <div role="group" aria-label={t('Language')} className="flex gap-1">
            {(['id', 'en'] as const).map((code) => (
                <Button
                    key={code}
                    size="sm"
                    variant={code === locale ? 'secondary' : 'ghost'}
                    aria-pressed={code === locale}
                    onClick={() =>
                        router.put(
                            update().url,
                            { locale: code },
                            { preserveScroll: true },
                        )
                    }
                >
                    {code.toUpperCase()}
                </Button>
            ))}
        </div>
    );
}
