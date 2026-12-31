import { Link, usePage } from '@inertiajs/react';
import {
    AudioLines,
    BookA,
    BookOpen,
    ChartNoAxesColumn,
    ChartSpline,
    CheckCheck,
    CreditCard,
    Drama,
    Gauge,
    GraduationCap,
    Languages,
    ListChecks,
    MessageSquareText,
    Package,
    PenLine,
    Repeat,
    ScrollText,
    ShieldCheck,
    SlidersHorizontal,
    Tags,
    Trophy,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { auditLogs, overview } from '@/routes/admin';
import { settings, usage } from '@/routes/admin/ai';
import { index as prompts } from '@/routes/admin/ai/prompts';
import { index as answers } from '@/routes/admin/answers';
import { index as content } from '@/routes/admin/content';
import { index as plans } from '@/routes/admin/plans';
import { show as reports } from '@/routes/admin/reports';
import { index as roles } from '@/routes/admin/roles';
import { index as subscriptions } from '@/routes/admin/subscriptions';
import { index as transactions } from '@/routes/admin/transactions';
import { index as users } from '@/routes/admin/users';
import type { NavItem } from '@/types';

type AdminItem = NavItem & { permission: string };

const contentItems: AdminItem[] = (
    [
        ['Courses', 'courses', BookOpen],
        ['Vocabulary', 'vocabularies', BookA],
        ['Grammar', 'grammar-topics', Languages],
        ['Exercises', 'exercises', PenLine],
        ['Tests', 'assessments', ListChecks],
        ['Vocabulary categories', 'vocabulary-categories', Tags],
        ['CEFR levels', 'cefr-levels', GraduationCap],
        ['Achievements', 'achievements', Trophy],
    ] as const
).map(([title, type, icon]) => ({
    title,
    href: content(type),
    icon,
    permission: 'content.view',
}));

contentItems.push({
    title: 'Answers to check',
    href: answers(),
    icon: CheckCheck,
    permission: 'content.manage',
});

const aiItems: AdminItem[] = [
    {
        title: 'Usage and cost',
        href: usage(),
        icon: Gauge,
        permission: 'ai.view_usage',
    },
    {
        title: 'Tutors',
        href: content('ai-tutors'),
        icon: AudioLines,
        permission: 'ai.manage',
    },
    {
        title: 'Scenarios',
        href: content('ai-scenarios'),
        icon: Drama,
        permission: 'ai.manage',
    },
    {
        title: 'Prompts',
        href: prompts(),
        icon: MessageSquareText,
        permission: 'ai.manage',
    },
    {
        title: 'AI settings',
        href: settings(),
        icon: SlidersHorizontal,
        permission: 'ai.manage',
    },
];

const salesItems: AdminItem[] = [
    {
        title: 'Transactions',
        href: transactions(),
        icon: CreditCard,
        permission: 'transactions.view',
    },
    {
        title: 'Subscriptions',
        href: subscriptions(),
        icon: Repeat,
        permission: 'subscriptions.view',
    },
    {
        title: 'Plans',
        href: plans(),
        icon: Package,
        permission: 'plans.manage',
    },
];

const adminNavItems: AdminItem[] = [
    {
        title: 'Overview',
        href: overview(),
        icon: ChartNoAxesColumn,
        permission: 'admin.access',
        exact: true,
    },
    {
        title: 'Reports',
        href: reports(),
        icon: ChartSpline,
        permission: 'reports.view',
    },
    { title: 'Users', href: users(), icon: Users, permission: 'users.view' },
    {
        title: 'Roles',
        href: roles(),
        icon: ShieldCheck,
        permission: 'roles.manage',
    },
    {
        title: 'Audit log',
        href: auditLogs(),
        icon: ScrollText,
        permission: 'audit.view',
    },
];

export function AppSidebar() {
    const { permissions } = usePage().props.auth;
    // Hanya kenyamanan tampilan. Hak akses diperiksa server.
    const allowed = (items: AdminItem[]) =>
        items.filter((item) => permissions.includes(item.permission));

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={overview()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain
                    items={allowed(contentItems)}
                    label="Learning content"
                />
                <NavMain items={allowed(aiItems)} label="AI Tutor" />
                <NavMain items={allowed(salesItems)} label="Sales" />
                <NavMain items={allowed(adminNavItems)} label="Admin" />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
