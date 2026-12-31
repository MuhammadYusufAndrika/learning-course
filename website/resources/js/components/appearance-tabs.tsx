import { Moon, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/hooks/use-appearance';
import { useT } from '@/lib/i18n';

const options = [
    { value: 'light', icon: Sun, label: 'Light' },
    { value: 'dark', icon: Moon, label: 'Dark' },
] as const;

export default function AppearanceTabs() {
    const t = useT();
    const { appearance, updateAppearance } = useAppearance();

    return (
        <div role="group" aria-label={t('Appearance')} className="flex gap-2">
            {options.map(({ value, icon: Icon, label }) => (
                <Button
                    key={value}
                    variant={appearance === value ? 'default' : 'outline'}
                    aria-pressed={appearance === value}
                    onClick={() => updateAppearance(value)}
                >
                    <Icon />
                    {t(label)}
                </Button>
            ))}
        </div>
    );
}
