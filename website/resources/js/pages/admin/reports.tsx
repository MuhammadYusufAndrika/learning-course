import { Form, Head, usePage } from '@inertiajs/react';
import { Download } from 'lucide-react';
import DataTable, { cell } from '@/components/admin/data-table';
import MetricGrid from '@/components/admin/metric-grid';
import type { Metric } from '@/components/admin/metric-grid';
import DayChart from '@/components/day-chart';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import ScoreRows from '@/components/learn/score-rows';
import RangeNav from '@/components/range-nav';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useDollars, useDuration, useMoney, useNumber, useT } from '@/lib/i18n';
import { exportMethod, rate, show } from '@/routes/admin/reports';

type MetricName =
    | 'new_users'
    | 'active_learners'
    | 'conversion_rate'
    | 'churn_rate'
    | 'revenue'
    | 'refunds'
    | 'google_revenue'
    | 'income'
    | 'payment_success_rate'
    | 'ai_cost'
    | 'ai_seconds'
    | 'ai_cost_per_user'
    | 'ai_cost_per_minute'
    | 'margin'
    | 'margin_rate'
    | 'study_seconds'
    | 'lessons'
    | 'exercises'
    | 'assessments'
    | 'conversations';

type Props = {
    range: number;
    ranges: number[];
    usd_rate: number | null;
    metrics: Record<
        MetricName,
        { value: number | null; previous: number | null }
    >;
    today: {
        users: number;
        dau: number;
        mau: number;
        paying: number;
        mrr: number;
        mrr_renewing: number;
        plans: { name: string; users: number }[];
    };
    days: {
        date: string;
        new_users: number;
        active_learners: number;
        revenue: number;
        google_revenue: number;
    }[];
    courses: {
        title: string;
        started: number;
        completed: number;
        percent: number;
    }[];
};

export default function Reports({
    range,
    ranges,
    usd_rate: usdRate,
    metrics,
    today,
    days,
    courses,
}: Props) {
    const t = useT();
    const number = useNumber();
    const money = useMoney();
    const dollars = useDollars();
    const duration = useDuration();
    const rupiah = (value: number) => money(value, 'IDR');
    const percent = (value: number) => `${number(value)}%`;
    const metric = (
        name: MetricName,
        label: string,
        format: (value: number) => string,
        note?: string,
    ): Metric => {
        const { value, previous } = metrics[name];

        return {
            label,
            value: value === null ? '-' : format(value),
            previous: previous === null ? undefined : format(previous),
            note,
        };
    };

    return (
        <div className="max-w-6xl space-y-12 p-6">
            <Head title={t('Reports')} />
            <div>
                <Heading
                    title={t('Reports')}
                    description={t(
                        '"Before" is the same number of days just before this period.',
                    )}
                />
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <RangeNav
                        range={range}
                        ranges={ranges}
                        href={(count) => show({ query: { days: count } }).url}
                    />
                    <Button variant="outline" size="sm" asChild>
                        <a href={exportMethod.url({ query: { days: range } })}>
                            <Download />
                            {t('Export to CSV')}
                        </a>
                    </Button>
                </div>
            </div>

            <Section title="Users">
                <MetricGrid
                    metrics={[
                        { label: 'Total users', value: number(today.users) },
                        metric('new_users', 'New users', number),
                        {
                            label: 'Active learners today',
                            value: number(today.dau),
                        },
                        {
                            label: 'Active learners in 30 days',
                            value: number(today.mau),
                        },
                    ]}
                />
                <div className="grid gap-10 lg:grid-cols-2">
                    <Chart title="New users per day">
                        <DayChart
                            days={days.map((day) => ({
                                date: day.date,
                                value: day.new_users,
                            }))}
                            format={number}
                            label={t('New users')}
                            minimumTop={4}
                        />
                    </Chart>
                    <Chart title="Active learners per day">
                        <DayChart
                            days={days.map((day) => ({
                                date: day.date,
                                value: day.active_learners,
                            }))}
                            format={number}
                            label={t('Active learners')}
                            minimumTop={4}
                        />
                    </Chart>
                </div>
            </Section>

            <Section
                title="Subscriptions"
                note="Lost subscribers had a paid plan when the period began and have none now."
            >
                <MetricGrid
                    metrics={[
                        { label: 'Paying users', value: number(today.paying) },
                        {
                            label: 'Value of running plans per month',
                            value: rupiah(today.mrr),
                            note: t(':amount renews automatically', {
                                amount: rupiah(today.mrr_renewing),
                            }),
                        },
                        metric(
                            'conversion_rate',
                            'Users who have ever paid',
                            percent,
                        ),
                        metric('churn_rate', 'Lost subscribers', percent),
                    ]}
                />
                <div className="max-w-2xl">
                    <ScoreRows
                        rows={today.plans.map((plan) => ({
                            key: plan.name,
                            label: plan.name,
                            percent:
                                today.users === 0
                                    ? 0
                                    : Math.round(
                                          (plan.users / today.users) * 100,
                                      ),
                            value: number(plan.users),
                            note: t('users'),
                        }))}
                    />
                </div>
            </Section>

            <Section
                title="Income"
                note="Google Play does not send amounts, so that part is estimated from the plan prices. Refunds are taken off the day of the payment."
            >
                <MetricGrid
                    metrics={[
                        metric('income', 'Total income', rupiah),
                        metric('revenue', 'Paid on the web', rupiah),
                        metric(
                            'google_revenue',
                            'Google Play, estimate',
                            rupiah,
                        ),
                        metric('refunds', 'Refunded', rupiah),
                        metric('payment_success_rate', 'Bills paid', percent),
                    ]}
                />
                <Chart title="Income per day">
                    <DayChart
                        days={days.map((day) => ({
                            date: day.date,
                            value: day.revenue + day.google_revenue,
                        }))}
                        format={rupiah}
                        label={t('Income')}
                        minimumTop={100000}
                    />
                </Chart>
            </Section>

            <Section title="AI cost and margin">
                <MetricGrid
                    metrics={[
                        metric('ai_cost', 'AI cost, estimate', dollars),
                        metric('ai_seconds', 'Time talked', duration),
                        metric('ai_cost_per_user', 'Cost per user', dollars),
                        metric(
                            'ai_cost_per_minute',
                            'Cost per minute',
                            dollars,
                        ),
                        ...(usdRate === null
                            ? []
                            : [
                                  metric('margin', 'Gross margin', rupiah),
                                  metric(
                                      'margin_rate',
                                      'Gross margin of income',
                                      percent,
                                  ),
                              ]),
                    ]}
                />
                <RateForm rate={usdRate} />
            </Section>

            <Section title="Learning">
                <MetricGrid
                    metrics={[
                        metric('study_seconds', 'Study time', duration),
                        metric('lessons', 'Lessons finished', number),
                        metric('exercises', 'Exercises finished', number),
                        metric('assessments', 'Tests taken', number),
                        metric('conversations', 'Conversations', number),
                    ]}
                />
                <DataTable
                    heads={['Course', '>Started', '>Finished', '>Share']}
                    empty={
                        courses.length === 0 &&
                        t('No student has started a course yet.')
                    }
                >
                    {courses.map((course, i) => (
                        <tr key={i}>
                            <td className={cell}>{course.title}</td>
                            {[
                                number(course.started),
                                number(course.completed),
                                percent(course.percent),
                            ].map((value, column) => (
                                <td
                                    key={column}
                                    className={`${cell} text-right tabular-nums`}
                                >
                                    {value}
                                </td>
                            ))}
                        </tr>
                    ))}
                </DataTable>
            </Section>
        </div>
    );
}

/** Kurs hanya dipakai untuk membandingkan biaya AI dalam dolar dengan pendapatan dalam rupiah. */
function RateForm({ rate: current }: { rate: number | null }) {
    const t = useT();
    const { permissions } = usePage().props.auth;
    const money = useMoney();

    return (
        <div className="max-w-2xl space-y-3 text-sm">
            <p className="text-muted-foreground">
                {current === null
                    ? t(
                          'The margin appears after an exchange rate is set, because AI cost is in dollars.',
                      )
                    : t(
                          'The margin is income minus AI cost at :rate per dollar. Payment fees, store fees, taxes, and servers are not included.',
                          { rate: money(current, 'IDR') },
                      )}
            </p>
            {permissions.includes('settings.manage') && (
                <Form {...rate.form()} options={{ preserveScroll: true }}>
                    {({ processing, errors }) => (
                        <>
                            <Label htmlFor="usd_rate">
                                {t('Rupiah for one US dollar')}
                            </Label>
                            <div className="mt-2 flex gap-2">
                                <Input
                                    id="usd_rate"
                                    name="usd_rate"
                                    type="number"
                                    min={1000}
                                    defaultValue={current ?? ''}
                                    className="w-40"
                                />
                                <Button variant="outline" disabled={processing}>
                                    {t('Save')}
                                </Button>
                            </div>
                            <InputError
                                message={errors.usd_rate}
                                className="mt-2"
                            />
                        </>
                    )}
                </Form>
            )}
        </div>
    );
}

function Section({
    title,
    note,
    children,
}: {
    title: string;
    note?: string;
    children: React.ReactNode;
}) {
    const t = useT();

    return (
        <section className="space-y-8 border-t pt-8">
            <div>
                <h2 className="text-lg font-semibold">{t(title)}</h2>
                {note && (
                    <p className="max-w-prose text-sm text-muted-foreground">
                        {t(note)}
                    </p>
                )}
            </div>
            {children}
        </section>
    );
}

function Chart({
    title,
    children,
}: {
    title: string;
    children: React.ReactNode;
}) {
    const t = useT();

    return (
        <div className="min-w-0">
            <h3 className="mb-5 font-medium">{t(title)}</h3>
            {children}
        </div>
    );
}

Reports.layout = {
    breadcrumbs: [{ title: 'Reports', href: show() }],
};
