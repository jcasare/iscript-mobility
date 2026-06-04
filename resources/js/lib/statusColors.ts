import type { LeadStatus } from '@/types/lead';

export interface StatusVisual {
    dot: string;
    text: string;
    pill: string;
    label: string;
}

export const STATUS_VISUALS: Record<LeadStatus, StatusVisual> = {
    new: {
        dot: 'bg-status-new',
        text: 'text-status-new',
        pill: 'bg-status-new/12 text-status-new ring-1 ring-status-new/22',
        label: 'New',
    },
    contacted: {
        dot: 'bg-status-contacted',
        text: 'text-status-contacted',
        pill: 'bg-status-contacted/12 text-status-contacted ring-1 ring-status-contacted/22',
        label: 'Contacted',
    },
    interview: {
        dot: 'bg-status-interview',
        text: 'text-status-interview',
        pill: 'bg-status-interview/12 text-status-interview ring-1 ring-status-interview/22',
        label: 'Interview',
    },
    qualified: {
        dot: 'bg-status-qualified',
        text: 'text-status-qualified',
        pill: 'bg-status-qualified/12 text-status-qualified ring-1 ring-status-qualified/22',
        label: 'Qualified',
    },
    rejected: {
        dot: 'bg-status-rejected',
        text: 'text-status-rejected',
        pill: 'bg-status-rejected/12 text-status-rejected ring-1 ring-status-rejected/22',
        label: 'Rejected',
    },
    converted: {
        dot: 'bg-status-converted',
        text: 'text-status-converted',
        pill: 'bg-status-converted/12 text-status-converted ring-1 ring-status-converted/22',
        label: 'Converted',
    },
};

export function statusVisual(status: LeadStatus): StatusVisual {
    return STATUS_VISUALS[status] ?? STATUS_VISUALS.new;
}
