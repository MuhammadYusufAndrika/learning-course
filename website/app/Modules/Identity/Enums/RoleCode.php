<?php

namespace App\Modules\Identity\Enums;

use App\Modules\Identity\Enums\PermissionCode as P;

enum RoleCode: string
{
    case Student = 'student';
    case ContentAdmin = 'content_admin';
    case SupportAdmin = 'support_admin';
    case FinanceAdmin = 'finance_admin';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::ContentAdmin => 'Content Admin',
            self::SupportAdmin => 'Support Admin',
            self::FinanceAdmin => 'Finance Admin',
            self::SuperAdmin => 'Super Admin',
        };
    }

    /**
     * Permission awal. Perubahan setelahnya dilakukan lewat halaman admin.
     *
     * @return list<P>
     */
    public function defaultPermissions(): array
    {
        return match ($this) {
            self::Student => [P::LearningUse],
            self::ContentAdmin => [P::AdminAccess, P::ContentView, P::ContentManage, P::ContentPublish, P::CefrManage],
            self::SupportAdmin => [P::AdminAccess, P::UsersView, P::TicketsManage, P::SubscriptionsView],
            self::FinanceAdmin => [P::AdminAccess, P::SubscriptionsView, P::TransactionsView, P::TransactionsExport, P::RefundsRequest, P::AiViewUsage, P::ReportsView],
            self::SuperAdmin => P::cases(),
        };
    }
}
