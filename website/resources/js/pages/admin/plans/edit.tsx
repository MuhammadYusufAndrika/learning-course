import { Form, Head } from '@inertiajs/react';
import DataTable, { cell } from '@/components/admin/data-table';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFormatDate, useMoney, useT } from '@/lib/i18n';
import { planFeatures } from '@/lib/labels';
import { index, store, update } from '@/routes/admin/plans';
import type { AdminPlan } from '@/types';

type Props = {
    plan:
        | (AdminPlan & {
              google: { product_id: string; base_plan_id: string } | null;
          })
        | null;
    features: { code: string; is_limit: boolean }[];
    versions: (AdminPlan & { created_at: string })[];
};

export default function PlanEdit({ plan, features, versions }: Props) {
    const t = useT();
    const money = useMoney();
    const formatDate = useFormatDate();
    const title = plan ? plan.name : t('New plan');

    return (
        <div className="max-w-3xl space-y-10 p-6">
            <Head title={title} />
            <section>
                <Heading
                    title={title}
                    description={
                        plan?.is_free
                            ? t(
                                  'Every account without a paid plan uses this. The AI minutes are given once.',
                              )
                            : t(
                                  'A new price, new minutes, or other features only count for new purchases.',
                              )
                    }
                />
                <Form
                    {...(plan ? update.form(plan.code) : store.form())}
                    transform={(data) => ({
                        ...data,
                        is_active: data.is_active === 'on',
                        features: Object.fromEntries(
                            features.map(({ code, is_limit }) => {
                                const value = data[`feature:${code}`];

                                return [
                                    code,
                                    is_limit ? (value ?? '') : value === 'on',
                                ];
                            }),
                        ),
                    })}
                    options={{ preserveScroll: true }}
                    className="grid gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-5 sm:grid-cols-2">
                                {plan === null && (
                                    <Field
                                        name="code"
                                        label={t('Code')}
                                        help={t(
                                            'Lower-case letters, digits, and hyphens. It cannot be changed later.',
                                        )}
                                        error={errors.code}
                                    />
                                )}
                                <Field
                                    name="name"
                                    label={t('Name')}
                                    value={plan?.name}
                                    error={errors.name}
                                />
                                {!plan?.is_free && (
                                    <Field
                                        name="price"
                                        type="number"
                                        label={t('Price per month in rupiah')}
                                        value={plan?.price}
                                        error={errors.price}
                                    />
                                )}
                                <Field
                                    name="quota_minutes"
                                    type="number"
                                    label={t('AI minutes')}
                                    value={plan?.quota_minutes}
                                    error={errors.quota_minutes}
                                />
                            </div>
                            <fieldset className="grid gap-4">
                                <legend className="mb-3 font-medium">
                                    {t('Features')}
                                </legend>
                                {features.map(({ code, is_limit }) =>
                                    is_limit ? (
                                        <Field
                                            key={code}
                                            name={`feature:${code}`}
                                            type="number"
                                            label={t(planFeatures[code])}
                                            help={t('Empty means no limit.')}
                                            value={
                                                plan?.features[code] as
                                                    | number
                                                    | null
                                                    | undefined
                                            }
                                            error={errors[`features.${code}`]}
                                            required={false}
                                        />
                                    ) : (
                                        <label
                                            key={code}
                                            className="flex items-center gap-2 text-sm"
                                        >
                                            <input
                                                type="checkbox"
                                                name={`feature:${code}`}
                                                defaultChecked={
                                                    plan?.features[code] ===
                                                    true
                                                }
                                                className="size-4 accent-primary"
                                            />
                                            {t(planFeatures[code])}
                                        </label>
                                    ),
                                )}
                            </fieldset>
                            {!plan?.is_free && (
                                <fieldset className="grid gap-5 sm:grid-cols-2">
                                    <legend className="mb-1 font-medium">
                                        {t('Google Play')}
                                    </legend>
                                    <p className="text-sm text-muted-foreground sm:col-span-2">
                                        {t(
                                            'Copy both IDs from the Play Console. The price in the app is set there. Leave both empty to sell this plan only on the web.',
                                        )}
                                    </p>
                                    <Field
                                        name="google_product_id"
                                        label={t('Product ID')}
                                        value={plan?.google?.product_id}
                                        error={errors.google_product_id}
                                        required={false}
                                    />
                                    <Field
                                        name="google_base_plan_id"
                                        label={t('Base plan ID')}
                                        value={plan?.google?.base_plan_id}
                                        error={errors.google_base_plan_id}
                                        required={false}
                                    />
                                </fieldset>
                            )}
                            {!plan?.is_free && (
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        name="is_active"
                                        defaultChecked={
                                            plan?.is_active ?? false
                                        }
                                        className="size-4 accent-primary"
                                    />
                                    {t('For sale')}
                                </label>
                            )}
                            <div>
                                <Button disabled={processing}>
                                    {t('Save')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </section>

            {versions.length > 1 && (
                <section className="space-y-3">
                    <Heading variant="small" title={t('Versions')} />
                    <DataTable
                        heads={[
                            '>Version',
                            'Created',
                            '>Price per month',
                            '>AI minutes',
                        ]}
                        empty={false}
                    >
                        {versions.map((version) => (
                            <tr key={version.version}>
                                <td className={`${cell} text-right`}>
                                    {version.version}
                                </td>
                                <td className={cell}>
                                    {formatDate(version.created_at)}
                                </td>
                                <td
                                    className={`${cell} text-right tabular-nums`}
                                >
                                    {money(version.price, version.currency)}
                                </td>
                                <td
                                    className={`${cell} text-right tabular-nums`}
                                >
                                    {version.quota_minutes}
                                </td>
                            </tr>
                        ))}
                    </DataTable>
                </section>
            )}
        </div>
    );
}

function Field({
    name,
    label,
    value,
    help,
    error,
    type = 'text',
    required = true,
}: {
    name: string;
    label: string;
    value?: string | number | null;
    help?: string;
    error?: string;
    type?: 'text' | 'number';
    required?: boolean;
}) {
    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={name}>{label}</Label>
            <Input
                id={name}
                name={name}
                type={type}
                min={type === 'number' ? 0 : undefined}
                defaultValue={value ?? ''}
                required={required}
            />
            {help && <p className="text-sm text-muted-foreground">{help}</p>}
            <InputError message={error} />
        </div>
    );
}

PlanEdit.layout = {
    breadcrumbs: [{ title: 'Plans', href: index() }],
};
