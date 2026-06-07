import type { AuthUser } from '@/types';

const WRITE_ROLES = ['super_admin', 'admin', 'manager', 'agent'];

export function canWriteLeads(user: AuthUser | null | undefined): boolean {
    if (!user) return false;
    return user.roles.some((r) => WRITE_ROLES.includes(r));
}

export function hasRole(user: AuthUser | null | undefined, roles: string[]): boolean {
    if (!user) return false;
    return user.roles.some((r) => roles.includes(r));
}
