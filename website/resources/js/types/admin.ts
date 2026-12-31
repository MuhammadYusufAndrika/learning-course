export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type RoleOption = { code: string; name: string };

export type UserSummary = {
    id: string;
    name: string;
    email: string;
    status: 'active' | 'suspended' | 'deleted';
    roles: string[];
    created_at: string | null;
    last_active_at: string | null;
};

export type AuditRow = {
    id: number;
    action: string;
    actor: string | null;
    subject: string | null;
    before: Record<string, unknown> | null;
    after: Record<string, unknown> | null;
    ip: string | null;
    created_at: string | null;
};
