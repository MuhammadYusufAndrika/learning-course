export type AiProvider = {
    code: string;
    kind: 'voice' | 'text';
    name: string;
    model: string;
    is_active: boolean;
    is_configured: boolean;
    env_name: string;
    prices: Record<string, number>;
};

export type AiGeneralSettings = {
    sessions_enabled: boolean;
    daily_cost_limit: number;
    free_minutes: number;
};

export type AiPromptVersion = {
    version: number;
    content: string;
    status: 'draft' | 'active' | 'retired';
    created_at: string | null;
};

export type DailyCost = { date: string; cost: number };
