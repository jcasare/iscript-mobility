import type { VehicleStatus } from '@/types/vehicle';

export const VEHICLE_STATUS_CLASSES: Record<VehicleStatus, string> = {
    draft: 'bg-muted text-muted-foreground ring-1 ring-border/60',
    available: 'bg-emerald-500/15 text-emerald-700 ring-1 ring-emerald-500/30 dark:text-emerald-300',
    reserved: 'bg-amber-500/15 text-amber-700 ring-1 ring-amber-500/30 dark:text-amber-300',
    assigned: 'bg-sky-500/15 text-sky-700 ring-1 ring-sky-500/30 dark:text-sky-300',
    sold: 'bg-violet-500/15 text-violet-700 ring-1 ring-violet-500/30 dark:text-violet-300',
    rented: 'bg-cyan-500/15 text-cyan-700 ring-1 ring-cyan-500/30 dark:text-cyan-300',
    maintenance: 'bg-orange-500/15 text-orange-700 ring-1 ring-orange-500/30 dark:text-orange-300',
    retired: 'bg-foreground/10 text-muted-foreground ring-1 ring-border/60',
};
