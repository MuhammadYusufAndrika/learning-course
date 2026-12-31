import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { index, update } from '@/routes/admin/roles';

type Props = {
    roles: {
        code: string;
        name: string;
        users_count: number;
        permissions: string[];
    }[];
    permissions: { code: string; name: string; module: string }[];
};

export default function Roles({ roles, permissions }: Props) {
    const t = useT();

    return (
        <div className="max-w-5xl space-y-10 p-6">
            <Head title={t('Role permissions')} />
            <Heading title={t('Role permissions')} />
            {roles.map((role) => {
                const locked = role.code === 'super_admin';

                return (
                    <Form
                        key={role.code}
                        {...update.form(role.code)}
                        transform={(data) => ({
                            permissions: data.permissions ?? [],
                        })}
                        options={{ preserveScroll: true }}
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <Heading
                                    variant="small"
                                    title={role.name}
                                    description={
                                        locked
                                            ? t(
                                                  'The Super Admin role always has every permission.',
                                              )
                                            : t(
                                                  'Users with this role: :count',
                                                  { count: role.users_count },
                                              )
                                    }
                                />
                                {!locked && (
                                    <>
                                        <div className="grid gap-x-6 gap-y-2 sm:grid-cols-2 lg:grid-cols-3">
                                            {permissions.map((permission) => (
                                                <label
                                                    key={permission.code}
                                                    className="flex items-center gap-2 text-sm"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        name="permissions[]"
                                                        value={permission.code}
                                                        defaultChecked={role.permissions.includes(
                                                            permission.code,
                                                        )}
                                                        className="size-4 shrink-0 accent-primary"
                                                    />
                                                    {t(permission.name)}
                                                </label>
                                            ))}
                                        </div>
                                        <InputError
                                            message={errors.permissions}
                                        />
                                        <Button size="sm" disabled={processing}>
                                            {t('Save')}
                                        </Button>
                                    </>
                                )}
                            </>
                        )}
                    </Form>
                );
            })}
        </div>
    );
}

Roles.layout = {
    breadcrumbs: [{ title: 'Roles', href: index() }],
};
