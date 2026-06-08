export type ContractType = 'work_and_pay' | 'outright' | 'rental';
export type ContractStatus = 'draft' | 'active' | 'completed' | 'defaulted' | 'cancelled';
export type ContractFrequency = 'weekly' | 'biweekly' | 'monthly';
export type PaymentItemStatus = 'pending' | 'paid' | 'partial' | 'overdue' | 'waived';
export type PaymentMethod = 'cash' | 'bank_transfer' | 'mobile_money' | 'cheque' | 'card' | 'other';

export interface CustomerRef {
    id: number;
    ulid: string;
    name: string;
}

export interface VehicleRef {
    id: number;
    ulid: string;
    make: string;
    model: string;
    year_made: number;
    photos?: { id: number; ulid: string; is_primary: boolean }[];
}

export interface DriverRef {
    id: number;
    ulid: string;
    full_name: string;
}

export interface ScheduleItem {
    id: number;
    ulid: string;
    position: number;
    due_date: string;
    amount_minor: number;
    paid_amount_minor: number;
    currency_code: string;
    status: PaymentItemStatus;
}

export interface PaymentRecord {
    id: number;
    ulid: string;
    paid_at: string;
    amount_minor: number;
    currency_code: string;
    method: PaymentMethod;
    reference: string | null;
    notes: string | null;
    recorded_by?: { id: number; name: string } | null;
}

export interface Contract {
    id: number;
    ulid: string;
    reference: string;
    type: ContractType;
    status: ContractStatus;
    total_amount_minor: number;
    downpayment_minor: number;
    installment_amount_minor: number | null;
    installments: number | null;
    frequency: ContractFrequency | null;
    currency_code: string;
    start_date: string;
    end_date: string | null;
    customer: CustomerRef;
    vehicle: VehicleRef;
    driver: DriverRef | null;
    lead?: { id: number; ulid: string; name: string; phone: string } | null;
    schedule_items?: ScheduleItem[];
    payments?: PaymentRecord[];
    notes: string | null;
}
