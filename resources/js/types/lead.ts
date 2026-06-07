export type LeadStatus = 'new' | 'contacted' | 'interview' | 'qualified' | 'rejected' | 'converted';

export type LeadType = 'work_and_pay' | 'buyer' | 'renter' | 'fleet_customer';

export interface Option<T extends string = string> {
    value: T;
    label: string;
}

export interface LeadAssignee {
    id: number;
    name: string;
}

export interface LeadStatusChange {
    id: number;
    lead_id: number;
    from_status: LeadStatus | null;
    to_status: LeadStatus;
    changed_by_user_id: number | null;
    changed_by?: { id: number; name: string } | null;
    reason: string | null;
    created_at: string;
}

export interface Lead {
    id: number;
    ulid: string;
    name: string;
    email: string | null;
    phone: string;
    lead_type: LeadType;
    status: LeadStatus;
    source: string | null;
    region: string | null;
    occupation: string | null;
    monthly_income_minor: number | null;
    monthly_income_currency: string | null;
    downpayment_minor: number | null;
    downpayment_currency: string | null;
    emergency_contact_name: string | null;
    emergency_contact_phone: string | null;
    vehicle_preference: string | null;
    vehicle_label: string | null;
    notes: string | null;
    signature_text: string | null;
    signed_at: string | null;
    assigned_to_user_id: number | null;
    assigned_to?: LeadAssignee | null;
    status_changes?: LeadStatusChange[];
    converted_at: string | null;
    rejected_at: string | null;
    created_at: string;
    updated_at: string;
}

export interface PaginatorLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginator<T> {
    data: T[];
    links: PaginatorLink[];
    current_page: number;
    from: number | null;
    last_page: number;
    per_page: number;
    to: number | null;
    total: number;
    path: string;
    first_page_url: string;
    last_page_url: string;
    next_page_url: string | null;
    prev_page_url: string | null;
}

export interface LeadFilters {
    status: string;
    type: string;
    q: string;
    sort: string;
    direction: 'asc' | 'desc';
}
