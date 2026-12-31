import type { AiQuota } from './conversation';

export type PlanFeatures = Record<string, boolean | number | null>;

export type PurchaseKind = 'new' | 'renewal' | 'upgrade' | 'downgrade';

export type Plan = {
    code: string;
    name: string;
    price: number;
    currency: string;
    billing_interval: 'month' | null;
    ai_quota_seconds: number;
    features: PlanFeatures;
};

export type PlanName = { code: string; name: string };

export type SubscriptionOverview = {
    plan: PlanName;
    is_paid: boolean;
    status: string | null;
    starts_at: string | null;
    ends_at: string | null;
    paid_until: string | null;
    is_canceled: boolean;
    source: 'web' | 'google' | 'apple' | null;
    is_auto_renewing: boolean;
    renews_as: PlanName | null;
    next: { plan: PlanName; starts_at: string; ends_at: string } | null;
};

export type PurchaseQuote = {
    plan: PlanName & { ai_quota_seconds: number };
    price: number;
    currency: string;
    kind: PurchaseKind;
    starts_at: string;
    ends_at: string;
    current_plan: string | null;
    forfeited_until: string | null;
    forfeited_seconds: number;
};

export type PaymentStatus =
    | 'pending'
    | 'failed'
    | 'canceled'
    | 'expired'
    | 'paid'
    | 'partially_refunded'
    | 'refunded';

export type Payment = {
    id: string;
    order_id: string;
    plan: PlanName;
    kind: PurchaseKind;
    amount: number;
    refunded_amount: number;
    currency: string;
    status: PaymentStatus;
    method: string | null;
    checkout_url: string | null;
    created_at: string;
    expires_at: string;
    paid_at: string | null;
};

/** Sisa kuota tanpa keterangan sesi, seperti di dashboard dan halaman langganan. */
export type QuotaSummary = Pick<
    AiQuota,
    | 'granted_seconds'
    | 'available_seconds'
    | 'is_low'
    | 'needs_verification'
    | 'ends_at'
>;

export type AppNotification = {
    id: string;
    type: string;
    title: string;
    body: string;
    path: string;
    read_at: string | null;
    created_at: string;
};

export type AdminPlan = PlanName & {
    version: number;
    is_free: boolean;
    price: number;
    currency: string;
    quota_minutes: number;
    is_active: boolean;
    features: PlanFeatures;
};
