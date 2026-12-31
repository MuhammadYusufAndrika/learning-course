import { Form, Head, usePage } from '@inertiajs/react';
import MetricGrid from '@/components/admin/metric-grid';
import QuotaPanel from '@/components/admin/quota-panel';
import type { LedgerRow } from '@/components/admin/quota-panel';
import SubscriptionTable from '@/components/admin/subscription-table';
import type { SubscriptionRow } from '@/components/admin/subscription-table';
import AuditTable from '@/components/audit-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import ScoreRows from '@/components/learn/score-rows';
import { Button } from '@/components/ui/button';
import {
    useDollars,
    useDuration,
    useFormatDate,
    useNumber,
    useT,
} from '@/lib/i18n';
import { index, roles as rolesRoute, status } from '@/routes/admin/users';
import type {
    AiQuota,
    AuditRow,
    RoleOption,
    StudySummary,
    UserSummary,
} from '@/types';

type Props = {
    user: UserSummary & {
        email_verified: boolean;
        two_factor: boolean;
        locale: string;
        timezone: string;
    };
    devices: {
        id: string;
        name: string;
        platform: string;
        last_used_at: string | null;
    }[];
    roles: RoleOption[];
    subscriptions: SubscriptionRow[] | null;
    progress: StudySummary & {
        xp: number;
        courses: {
            title: string;
            completed: number;
            total: number;
            percent: number;
        }[];
    };
    usage: { conversations: number; seconds: number; cost: number } | null;
    quota: AiQuota;
    ledger: LedgerRow[];
    history: AuditRow[] | null;
};

export default function UserShow({
    user,
    devices,
    roles,
    subscriptions,
    progress,
    usage,
    quota,
    ledger,
    history,
}: Props) {
    const t = useT();
    const formatDate = useFormatDate();
    const number = useNumber();
    const duration = useDuration();
    const dollars = useDollars();
    const { auth } = usePage().props;
    const can = (permission: string) => auth.permissions.includes(permission);
    const isActive = user.status === 'active';
    const facts = [
        ['Status', t(user.status)],
        ['Verified email', t(user.email_verified ? 'Yes' : 'No')],
        ['Two-factor authentication', t(user.two_factor ? 'Yes' : 'No')],
        ['Language', user.locale.toUpperCase()],
        ['Time zone', user.timezone],
        ['Joined', formatDate(user.created_at)],
        ['Last active', formatDate(user.last_active_at)],
    ];

    return (
        <div className="max-w-5xl space-y-10 p-6">
            <Head title={user.name} />
            <section>
                <Heading title={user.name} description={user.email} />
                <dl className="grid grid-cols-2 gap-x-8 gap-y-4 text-sm md:grid-cols-4">
                    {facts.map(([label, value]) => (
                        <div key={label}>
                            <dt className="text-muted-foreground">
                                {t(label)}
                            </dt>
                            <dd className="mt-0.5 font-medium">{value}</dd>
                        </div>
                    ))}
                </dl>
                {can('users.suspend') && auth.user.id !== user.id && (
                    <Form
                        {...status.form(user.id)}
                        transform={() => ({
                            status: isActive ? 'suspended' : 'active',
                        })}
                        options={{ preserveScroll: true }}
                        className="mt-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <Button
                                    variant={
                                        isActive ? 'destructive' : 'outline'
                                    }
                                    disabled={processing}
                                >
                                    {isActive
                                        ? t('Suspend account')
                                        : t('Restore account')}
                                </Button>
                                <InputError
                                    message={errors.status}
                                    className="mt-2"
                                />
                            </>
                        )}
                    </Form>
                )}
            </section>

            {can('roles.manage') && (
                <section>
                    <Heading variant="small" title={t('Roles')} />
                    <Form
                        {...rolesRoute.form(user.id)}
                        transform={(data) => ({ roles: data.roles ?? [] })}
                        options={{ preserveScroll: true }}
                        className="mt-3 space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="flex flex-wrap gap-x-6 gap-y-2">
                                    {roles.map((role) => (
                                        <label
                                            key={role.code}
                                            className="flex items-center gap-2 text-sm"
                                        >
                                            <input
                                                type="checkbox"
                                                name="roles[]"
                                                value={role.code}
                                                defaultChecked={user.roles.includes(
                                                    role.code,
                                                )}
                                                className="size-4 shrink-0 accent-primary"
                                            />
                                            {role.name}
                                        </label>
                                    ))}
                                </div>
                                <InputError message={errors.roles} />
                                <Button size="sm" disabled={processing}>
                                    {t('Save roles')}
                                </Button>
                            </>
                        )}
                    </Form>
                </section>
            )}

            <section className="space-y-5">
                <Heading variant="small" title={t('Learning')} />
                <MetricGrid
                    metrics={[
                        {
                            label: 'Lessons finished',
                            value: number(progress.lessons_completed),
                        },
                        {
                            label: 'Study time',
                            value: duration(progress.seconds_total),
                        },
                        {
                            label: 'Days in a row',
                            value: number(progress.streak_days),
                        },
                        { label: 'XP', value: number(progress.xp) },
                        ...(usage
                            ? [
                                  {
                                      label: 'AI conversations',
                                      value: number(usage.conversations),
                                      note: duration(usage.seconds),
                                  },
                                  {
                                      label: 'AI cost, estimate',
                                      value: dollars(usage.cost),
                                  },
                              ]
                            : []),
                    ]}
                />
                {progress.courses.length > 0 && (
                    <ScoreRows
                        rows={progress.courses.map((course, i) => ({
                            key: String(i),
                            label: course.title,
                            percent: course.percent,
                            value: `${course.completed}/${course.total}`,
                            note: t('lessons'),
                        }))}
                    />
                )}
            </section>

            {subscriptions && (
                <section className="space-y-3">
                    <Heading variant="small" title={t('Subscriptions')} />
                    <SubscriptionTable rows={subscriptions} showUser={false} />
                </section>
            )}

            <QuotaPanel
                userId={user.id}
                quota={quota}
                ledger={ledger}
                canAdjust={can('quota.adjust')}
            />

            <section className="space-y-3">
                <Heading variant="small" title={t('Mobile devices')} />
                {devices.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {t('No devices are signed in.')}
                    </p>
                ) : (
                    <ul className="divide-y rounded-lg border text-sm">
                        {devices.map((device) => (
                            <li
                                key={device.id}
                                className="flex justify-between gap-4 px-4 py-2"
                            >
                                <span>
                                    {device.name} ({device.platform})
                                </span>
                                <span className="text-muted-foreground">
                                    {formatDate(device.last_used_at)}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </section>

            {history && (
                <section className="space-y-3">
                    <Heading variant="small" title={t('History')} />
                    <AuditTable rows={history} />
                </section>
            )}
        </div>
    );
}

UserShow.layout = {
    breadcrumbs: [{ title: 'Users', href: index() }],
};
