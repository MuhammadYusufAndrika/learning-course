import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import Pager from '@/components/pager';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useFormatDate, useT } from '@/lib/i18n';
import { index, show } from '@/routes/admin/users';
import type { Paginated, RoleOption, UserSummary } from '@/types';

type Props = {
    users: Paginated<UserSummary>;
    filters: { search: string; status: string; role: string };
    roles: RoleOption[];
};

const selectClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none';

export default function UsersIndex({ users, filters, roles }: Props) {
    const t = useT();
    const formatDate = useFormatDate();

    return (
        <div className="space-y-4 p-6">
            <Head title={t('Users')} />
            <Heading title={t('Users')} />

            <Form {...index.form()} className="flex flex-wrap gap-2">
                <Input
                    name="search"
                    type="search"
                    defaultValue={filters.search}
                    aria-label={t('Name or email')}
                    placeholder={t('Name or email')}
                    className="w-full sm:w-64"
                />
                <select
                    name="status"
                    defaultValue={filters.status}
                    aria-label={t('Status')}
                    className={selectClass}
                >
                    <option value="">{t('All statuses')}</option>
                    <option value="active">{t('Active')}</option>
                    <option value="suspended">{t('Suspended')}</option>
                </select>
                <select
                    name="role"
                    defaultValue={filters.role}
                    aria-label={t('Roles')}
                    className={selectClass}
                >
                    <option value="">{t('All roles')}</option>
                    {roles.map((role) => (
                        <option key={role.code} value={role.code}>
                            {role.name}
                        </option>
                    ))}
                </select>
                <Button type="submit" variant="secondary">
                    {t('Filter')}
                </Button>
            </Form>

            {users.data.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    {t('No users match this search.')}
                </p>
            ) : (
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b bg-muted/50 text-muted-foreground">
                            <tr>
                                {['Name', 'Roles', 'Status', 'Last active'].map(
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
                            {users.data.map((user) => (
                                <tr key={user.id}>
                                    <td className="px-4 py-2">
                                        <Link
                                            href={show(user.id)}
                                            className="font-medium underline-offset-4 hover:underline"
                                        >
                                            {user.name}
                                        </Link>
                                        <div className="text-muted-foreground">
                                            {user.email}
                                        </div>
                                    </td>
                                    <td className="px-4 py-2">
                                        {roles
                                            .filter((role) =>
                                                user.roles.includes(role.code),
                                            )
                                            .map((role) => role.name)
                                            .join(', ') || '-'}
                                    </td>
                                    <td className="px-4 py-2">
                                        <Badge
                                            variant={
                                                user.status === 'active'
                                                    ? 'secondary'
                                                    : 'destructive'
                                            }
                                        >
                                            {t(user.status)}
                                        </Badge>
                                    </td>
                                    <td className="px-4 py-2 whitespace-nowrap">
                                        {formatDate(user.last_active_at)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
            <Pager page={users} />
        </div>
    );
}

UsersIndex.layout = {
    breadcrumbs: [{ title: 'Users', href: index() }],
};
