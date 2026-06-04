import type { LeadType } from '@/types/lead';

export interface LeadTypeMeta {
    numeral: string;
    label: string;
    blurb: string;
}

export const LEAD_TYPE_META: Record<LeadType, LeadTypeMeta> = {
    work_and_pay: {
        numeral: '01',
        label: 'Work & Pay',
        blurb: 'Earn while you own. Drive today, pay on your schedule.',
    },
    buyer: {
        numeral: '02',
        label: 'Outright Buyer',
        blurb: 'Pay once. Drive away. Full ownership from day one.',
    },
    renter: {
        numeral: '03',
        label: 'Renter',
        blurb: 'Short-term mobility. Daily, weekly, monthly.',
    },
    fleet_customer: {
        numeral: '04',
        label: 'Fleet Customer',
        blurb: 'Vehicles for your business. Lease, manage, scale.',
    },
};

export function leadTypeMeta(type: LeadType): LeadTypeMeta {
    return LEAD_TYPE_META[type];
}

export const GHANA_REGIONS = [
    'Greater Accra',
    'Ashanti',
    'Western',
    'Eastern',
    'Central',
    'Volta',
    'Northern',
    'Upper East',
    'Upper West',
    'Bono',
    'Bono East',
    'Ahafo',
    'Western North',
    'Oti',
    'Savannah',
    'North East',
] as const;
