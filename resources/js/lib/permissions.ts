import type { AuthUser } from '@/types';

export function can(user: AuthUser | null | undefined, permission: string): boolean {
    if (!user) return false;
    if (user.roles.includes('super_admin')) return true;
    return user.permissions.includes(permission);
}

export function canAny(user: AuthUser | null | undefined, permissions: string[]): boolean {
    if (!user) return false;
    if (user.roles.includes('super_admin')) return true;
    return permissions.some((p) => user.permissions.includes(p));
}

// Kept for backwards compatibility with existing call sites that asked
// "can this user write to leads?" — answered by the more specific
// permissions now.
export function canWriteLeads(user: AuthUser | null | undefined): boolean {
    return canAny(user, ['leads.create', 'leads.update_status']);
}
