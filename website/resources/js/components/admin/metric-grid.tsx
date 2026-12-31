import { useT } from '@/lib/i18n';

export type Metric = {
    label: string;
    value: string;
    /** Nilai pada periode sebelumnya, jika bisa dibandingkan. */
    previous?: string;
    note?: string;
};

/** Angka besar beserta nilai periode sebelumnya. */
export default function MetricGrid({ metrics }: { metrics: Metric[] }) {
    const t = useT();

    return (
        <dl className="grid grid-cols-2 gap-x-8 gap-y-6 lg:grid-cols-4">
            {metrics.map((metric) => (
                <div key={metric.label}>
                    <dt className="text-sm text-muted-foreground">
                        {t(metric.label)}
                    </dt>
                    <dd className="mt-1 text-2xl font-semibold">
                        {metric.value}
                    </dd>
                    {metric.previous !== undefined && (
                        <dd className="text-sm text-muted-foreground tabular-nums">
                            {t('Before: :value', { value: metric.previous })}
                        </dd>
                    )}
                    {metric.note && (
                        <dd className="text-sm text-muted-foreground">
                            {t(metric.note)}
                        </dd>
                    )}
                </div>
            ))}
        </dl>
    );
}
