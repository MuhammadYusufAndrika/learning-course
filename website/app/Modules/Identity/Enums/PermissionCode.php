<?php

namespace App\Modules\Identity\Enums;

enum PermissionCode: string
{
    case LearningUse = 'learning.use';
    case AdminAccess = 'admin.access';
    case ContentView = 'content.view';
    case ContentManage = 'content.manage';
    case ContentPublish = 'content.publish';
    case CefrManage = 'cefr.manage';
    case UsersView = 'users.view';
    case UsersSuspend = 'users.suspend';
    case TicketsManage = 'tickets.manage';
    case SubscriptionsView = 'subscriptions.view';
    case PlansManage = 'plans.manage';
    case TransactionsView = 'transactions.view';
    case TransactionsExport = 'transactions.export';
    case RefundsRequest = 'refunds.request';
    case RefundsApprove = 'refunds.approve';
    case AiViewUsage = 'ai.view_usage';
    case AiManage = 'ai.manage';
    case QuotaAdjust = 'quota.adjust';
    case ReportsView = 'reports.view';
    case RolesManage = 'roles.manage';
    case SettingsManage = 'settings.manage';
    case AuditView = 'audit.view';

    public function label(): string
    {
        return match ($this) {
            self::LearningUse => 'Use learning features',
            self::AdminAccess => 'Open the admin area',
            self::ContentView => 'View learning content',
            self::ContentManage => 'Create and edit content',
            self::ContentPublish => 'Publish content',
            self::CefrManage => 'Manage CEFR levels',
            self::UsersView => 'View users',
            self::UsersSuspend => 'Suspend and restore users',
            self::TicketsManage => 'Handle support tickets',
            self::SubscriptionsView => 'View subscriptions',
            self::PlansManage => 'Manage plans and prices',
            self::TransactionsView => 'View transactions',
            self::TransactionsExport => 'Export transactions',
            self::RefundsRequest => 'Request refunds',
            self::RefundsApprove => 'Approve refunds',
            self::AiViewUsage => 'View AI usage and cost',
            self::AiManage => 'Manage AI tutors and prompts',
            self::QuotaAdjust => 'Adjust AI quota',
            self::ReportsView => 'View reports',
            self::RolesManage => 'Manage roles',
            self::SettingsManage => 'Manage system settings',
            self::AuditView => 'View the audit log',
        };
    }

    public function module(): string
    {
        return explode('.', $this->value)[0];
    }
}
