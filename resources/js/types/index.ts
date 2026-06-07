import type { LucideIcon } from 'lucide-vue-next';

export interface AuthUser {
    id: number;
    ulid: string;
    name: string;
    email: string;
    roles: string[];
    permissions: string[];
    avatar_url: string | null;
    initials: string;
}

export interface Auth {
    user: AuthUser | null;
}

export interface ImpersonatorRef {
    id: number;
    name: string;
    email: string;
}

export interface Impersonation {
    active: boolean;
    impersonator: ImpersonatorRef | null;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface Branding {
    name: string;
    legal_name: string;
    support_email: string | null;
    support_phone: string | null;
    support_phone_alt: string | null;
    address: string | null;
    default_currency: string;
}

export interface FlashMessages {
    success: string | null;
    error: string | null;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    impersonation: Impersonation;
    branding: Branding;
    flash: FlashMessages;
    errors: Record<string, string>;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;
